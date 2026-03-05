<?php
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', 'stherb_block_restricted_country_rates', 5, 2);
function stherb_block_restricted_country_rates($rates, $package) {
    $country = '';

    if (!empty($package['destination']['country'])) {
        $country = (string) $package['destination']['country'];
    } else {
        $country = stherb_get_customer_shipping_country();
    }

    $is_restricted = stherb_is_restricted_country($country);

    if (function_exists('WC') && WC() && WC()->session) {
        WC()->session->set('stherb_shipping_blocked', $is_restricted ? 'yes' : 'no');
    }

    if ($is_restricted) {
        return [];
    }

    return $rates;
}

add_filter('woocommerce_no_shipping_available_html', 'stherb_restricted_shipping_notice', 20);
add_filter('woocommerce_cart_no_shipping_available_html', 'stherb_restricted_shipping_notice', 20);
function stherb_restricted_shipping_notice($message) {
    if (!stherb_should_show_restricted_shipping_notice()) {
        return $message;
    }

    return esc_html__('Shipping to this destination is temporarily unavailable due to logistics restrictions.', 'stherb-shipping-manager');
}

function stherb_should_show_restricted_shipping_notice() {
    if (function_exists('WC') && WC() && WC()->session) {
        $blocked_flag = WC()->session->get('stherb_shipping_blocked');
        if ($blocked_flag === 'yes') {
            return true;
        }

        if ($blocked_flag === 'no') {
            return false;
        }
    }

    return stherb_is_restricted_country(stherb_get_customer_shipping_country());
}
