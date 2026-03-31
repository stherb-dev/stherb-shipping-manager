<?php
if (!defined('ABSPATH')) exit;

/**
 * Inject Standard Shipping into every package automatically —
 * no WooCommerce zone configuration needed.
 *
 * The user only needs to:
 *   1. Disable/remove any "Free Shipping" WC methods from zones.
 *   2. Keep Express (DHL / Weight Based) in zones as before.
 *
 * Standard pricing is fully controlled by this plugin:
 *   subtotal <  100  →  $10  (filterable via 'stherb_standard_shipping_cost')
 *   subtotal >= 100  →  FREE
 *
 * Priority 9: runs after restriction filter (priority 5)
 *             but before pricing rules (priority 10000).
 */
add_filter('woocommerce_package_rates', 'stherb_inject_standard_rate', 9, 2);
function stherb_inject_standard_rate($rates, $package) {

    // Restricted country — restriction filter already blocked other rates,
    // make sure we don't inject Standard either.
    $country = !empty($package['destination']['country'])
        ? (string) $package['destination']['country']
        : stherb_get_customer_shipping_country();

    if (stherb_is_restricted_country($country)) {
        return $rates;
    }

    // Already injected (avoid duplicates on re-calculation)
    if (isset($rates['stherb_standard:0'])) {
        return $rates;
    }

    if (!function_exists('WC') || !WC() || !WC()->cart) {
        return $rates;
    }

    $subtotal = WC()->cart->get_subtotal();

    // subtotal > 200 → Express only, hide Standard (no choice needed)
    if ($subtotal > 200) {
        return $rates;
    }

    $is_free = ($subtotal >= 100);

    $standard_rate = new WC_Shipping_Rate(
        'stherb_standard:0',
        stherb_format_shipping_label('standard', $is_free),
        $is_free ? 0 : apply_filters('stherb_standard_shipping_cost', 10),
        [],
        'stherb_standard',
        0
    );

    // Prepend Standard so it always appears first
    $rates = array_merge(['stherb_standard:0' => $standard_rate], $rates);

    return $rates;
}
