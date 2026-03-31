<?php
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', 'stherb_price_rules', 10000, 2);
function stherb_price_rules($rates, $package) {

    $subtotal = WC()->cart->get_subtotal();

    // subtotal < 100  → Standard $10,   Express = WC configured price
    // subtotal >= 100 → Standard FREE,  Express = WC configured price
    // subtotal > 200  → Standard FREE,  Express = FREE (auto-select Express)
    $is_standard_free = ($subtotal >= 100);
    $is_express_free  = ($subtotal > 200);

    foreach ($rates as $id => $rate) {

        // Standard Shipping
        if (stherb_rate_is_standard($rate, $package)) {
            // Our custom method (stherb_standard) already sets its own cost
            // in calculate_shipping() — skip to avoid double-processing.
            if (stherb_get_rate_method_id($rate) === 'stherb_standard') {
                continue;
            }

            // Fallback: override any other WC method titled "Standard"
            if ($is_standard_free) {
                $rate->cost  = 0;
                $rate->label = stherb_format_shipping_label('standard', true);
            } else {
                $rate->cost  = apply_filters('stherb_standard_shipping_cost', 10);
                $rate->label = stherb_format_shipping_label('standard');
            }
        }

        // Express Shipping — cost kept from WooCommerce config unless free
        if (stherb_rate_is_express($rate, $package)) {
            if ($is_express_free) {
                $rate->cost  = 0;
                $rate->label = stherb_format_shipping_label('express', true);
            } else {
                $rate->label = stherb_format_shipping_label('express');
                // cost: unchanged — uses WooCommerce configured value
            }
        }
    }

    return $rates;
}
