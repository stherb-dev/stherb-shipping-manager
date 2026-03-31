<?php
if (!defined('ABSPATH')) exit;

function stherb_get_restricted_countries() {
    return [
        'BH', 'EG', 'IR', 'IQ', 'IL', 'JO', 'KW', 'LB',
        'OM', 'QA', 'SA', 'SY', 'TR', 'AE', 'YE',
    ];
}

function stherb_is_restricted_country($country) {
    $country = strtoupper(trim((string) $country));
    if ($country === '') {
        return false;
    }

    return in_array($country, stherb_get_restricted_countries(), true);
}

function stherb_rate_is_standard($rate, $package = []) {
    // Always match our own custom Standard Shipping method
    if (stherb_get_rate_method_id($rate) === 'stherb_standard') {
        return true;
    }

    $instance_title = stherb_get_rate_instance_title($rate, $package);
    $label = stherb_get_rate_label_text($rate);

    return stherb_text_contains_keyword($instance_title, 'standard')
        || stherb_text_contains_keyword($label, 'standard');
}

function stherb_rate_is_express($rate, $package = []) {
    $instance_title = stherb_get_rate_instance_title($rate, $package);
    $label = stherb_get_rate_label_text($rate);
    $method_id = stherb_get_rate_method_id($rate);

    return stherb_text_contains_keyword($instance_title, 'express')
        || stherb_text_contains_keyword($instance_title, 'dhl')
        || stherb_text_contains_keyword($label, 'express')
        || stherb_text_contains_keyword($label, 'dhl')
        || stherb_text_contains_keyword($method_id, 'dhl');
}

function stherb_format_shipping_label($type, $is_free = false) {
    $label = ($type === 'express') ? 'Express' : 'Standard';
    if ($is_free) {
        $label .= ' - FREE';
    }

    return $label;
}

function stherb_get_customer_shipping_country() {
    if (!function_exists('WC') || !WC() || !WC()->customer) {
        return '';
    }

    return strtoupper((string) WC()->customer->get_shipping_country());
}

function stherb_get_customer_destination_package() {
    if (!function_exists('WC') || !WC() || !WC()->customer) {
        return [];
    }

    return [
        'destination' => [
            'country'  => (string) WC()->customer->get_shipping_country(),
            'state'    => (string) WC()->customer->get_shipping_state(),
            'postcode' => (string) WC()->customer->get_shipping_postcode(),
            'city'     => (string) WC()->customer->get_shipping_city(),
        ],
    ];
}

function stherb_is_shipping_address_missing() {
    if (!function_exists('WC') || !WC() || !WC()->customer) {
        return true;
    }

    $customer = WC()->customer;
    if (is_callable([$customer, 'has_full_shipping_address'])) {
        return !$customer->has_full_shipping_address();
    }

    $country = trim((string) $customer->get_shipping_country());
    $address_1 = trim((string) $customer->get_shipping_address_1());
    $city = trim((string) $customer->get_shipping_city());
    $postcode = trim((string) $customer->get_shipping_postcode());

    return ($country === '' || ($address_1 === '' && $city === '' && $postcode === ''));
}

function stherb_get_express_eta_text($standard_eta_text) {
    if (!preg_match('/(\d+)\s*[–-]\s*(\d+)/u', (string) $standard_eta_text, $matches)) {
        return '';
    }

    $standard_min = (int) $matches[1];
    $standard_max = (int) $matches[2];

    $express_min = max(1, $standard_min - 4);
    $express_max = max($express_min, $standard_max - 2);

    return sprintf('Estimated %d–%d business days', $express_min, $express_max);
}

function stherb_get_rate_instance_title($rate, $package = []) {
    $method_id = stherb_get_rate_method_id($rate);
    $instance_id = stherb_get_rate_instance_id($rate);

    if ($method_id === '') {
        return '';
    }

    $titles = stherb_get_zone_method_titles($package);
    $key = $method_id . ':' . $instance_id;

    if (!isset($titles[$key])) {
        return '';
    }

    return $titles[$key];
}

function stherb_get_zone_method_titles($package = []) {
    static $cache = [];

    if (!class_exists('WC_Shipping_Zones')) {
        return [];
    }

    $destination = [];
    if (isset($package['destination']) && is_array($package['destination'])) {
        $destination = $package['destination'];
    }

    $cache_key = md5(wp_json_encode($destination));
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }

    $titles = [];
    $zone = WC_Shipping_Zones::get_zone_matching_package($package);
    if ($zone && is_callable([$zone, 'get_shipping_methods'])) {
        $shipping_methods = $zone->get_shipping_methods(true);
        foreach ($shipping_methods as $shipping_method) {
            if (!is_object($shipping_method) || empty($shipping_method->id)) {
                continue;
            }

            $method_id = (string) $shipping_method->id;
            $instance_id = isset($shipping_method->instance_id) ? (int) $shipping_method->instance_id : 0;
            $configured_title = '';

            if (!empty($shipping_method->title)) {
                $configured_title = (string) $shipping_method->title;
            } elseif (is_callable([$shipping_method, 'get_method_title'])) {
                $configured_title = (string) $shipping_method->get_method_title();
            } elseif (!empty($shipping_method->method_title)) {
                $configured_title = (string) $shipping_method->method_title;
            }

            $titles[$method_id . ':' . $instance_id] = strtolower(wp_strip_all_tags($configured_title));
        }
    }

    $cache[$cache_key] = $titles;
    return $titles;
}

function stherb_get_rate_label_text($rate) {
    if (is_object($rate) && is_callable([$rate, 'get_label'])) {
        return strtolower(wp_strip_all_tags((string) $rate->get_label()));
    }

    if (is_object($rate) && isset($rate->label)) {
        return strtolower(wp_strip_all_tags((string) $rate->label));
    }

    return '';
}

function stherb_get_rate_method_id($rate) {
    if (is_object($rate) && is_callable([$rate, 'get_method_id'])) {
        return strtolower((string) $rate->get_method_id());
    }

    if (is_object($rate) && isset($rate->method_id)) {
        return strtolower((string) $rate->method_id);
    }

    return '';
}

function stherb_get_rate_instance_id($rate) {
    if (is_object($rate) && is_callable([$rate, 'get_instance_id'])) {
        return (int) $rate->get_instance_id();
    }

    if (is_object($rate) && isset($rate->instance_id)) {
        return (int) $rate->instance_id;
    }

    return 0;
}

function stherb_text_contains_keyword($text, $keyword) {
    return strpos((string) $text, (string) $keyword) !== false;
}
