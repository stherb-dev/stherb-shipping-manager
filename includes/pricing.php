<?php
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', 'stherb_price_rules', 10000, 2);
function stherb_price_rules($rates, $package) {

    $subtotal = WC()->cart->get_subtotal();

    foreach ($rates as $id => $rate) {

        // Standard Shipping
        if (stherb_rate_is_standard($rate, $package)) {
            if ($subtotal >= 100) {
                $rate->cost  = 0;
                $rate->label = stherb_format_shipping_label('standard', true);
            } else {
                $rate->cost  = 10;
                $rate->label = stherb_format_shipping_label('standard');
            }
        }

        // Express Shipping (dynamic from WooCommerce configured methods)
        if (stherb_rate_is_express($rate, $package)) {

            if ($subtotal >= 200) {
                $rate->cost  = 0;
                $rate->label = stherb_format_shipping_label('express', true);
            } else {
                $rate->label = stherb_format_shipping_label('express');
            }
        }
    }

    return $rates;
}
