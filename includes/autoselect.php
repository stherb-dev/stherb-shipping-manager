<?php
if (!defined('ABSPATH')) exit;

/* ============================================================
 * 1) Auto-select shipping method based on address and subtotal
 *    Uses woocommerce_shipping_chosen_method filter (runs during
 *    rate calculation, not rendering) — safe, no infinite loops.
 *
 *    Rules:
 *    - No address        → Standard
 *    - Subtotal > 200    → Express
 *    - Subtotal <= 200   → Standard
 * ============================================================ */
add_filter('woocommerce_shipping_chosen_method', 'stherb_auto_select_shipping_method', 10, 3);
function stherb_auto_select_shipping_method($default, $rates, $chosen_method) {

    if (empty($rates) || !function_exists('WC') || !WC() || !WC()->cart) {
        return $default;
    }

    $subtotal       = WC()->cart->get_subtotal();
    $address_missing = stherb_is_shipping_address_missing();

    // No address: default to Standard
    if ($address_missing) {
        foreach ($rates as $rate_id => $rate) {
            if (stherb_rate_is_standard($rate)) {
                return $rate_id;
            }
        }
        return $default;
    }

    // Subtotal > 200: auto-select Express
    if ($subtotal > 200) {
        foreach ($rates as $rate_id => $rate) {
            if (stherb_rate_is_express($rate)) {
                return $rate_id;
            }
        }
    }

    // Subtotal <= 200: default to Standard
    foreach ($rates as $rate_id => $rate) {
        if (stherb_rate_is_standard($rate)) {
            return $rate_id;
        }
    }

    return $default;
}

/* ============================================================
 * 2) Add ETA to shipping label (Standard and Express)
 * ============================================================ */

/**
 * การเติม ETA ต้องทำตอนเรนเดอร์ label เท่านั้น
 * ไม่สามารถทำใน woocommerce_package_rates ได้
 * เพราะ label จะถูก plugin DHL/Theme เขียนทับทีหลัง
 */
add_filter('woocommerce_cart_shipping_method_full_label', 'stherb_add_eta_to_standard_label', 10, 2);
function stherb_add_eta_to_standard_label($label, $method) {

    // Skip if ETA is already appended.
    if (strpos($label, 'stherb-eta') !== false) {
        return $label;
    }

    // ถ้าไม่ใช่ลูกค้า / ไม่มี country ให้คืนค่าเดิม
    if (!WC()->customer) {
        return $label;
    }

    $package = stherb_get_customer_destination_package();

    // Only add ETA for Standard/Express shipping types.
    $is_standard = stherb_rate_is_standard($method, $package);
    $is_express  = stherb_rate_is_express($method, $package);
    if (!$is_standard && !$is_express) {
        return $label;
    }

    // Country — CA, US, TH, AU, etc
    $country = WC()->customer->get_shipping_country();
    if (empty($country)) {
        return $label;
    }

    // หาโซนตามประเทศ
    $zone = stherb_get_zone($country);
    if (empty($zone)) {
        return $label;
    }

    // หา ETA ของโซน
    $eta_text = stherb_get_eta($zone);
    if (empty($eta_text)) {
        return $label;
    }

    if ($is_express) {
        $express_eta = stherb_get_express_eta_text($eta_text);
        if (!empty($express_eta)) {
            $eta_text = $express_eta;
        }
    }

    // เพิ่มบรรทัด ETA ใต้ label
    $label .= '<br><small class="stherb-eta">' . esc_html($eta_text) . '</small>';

    return $label;
}
