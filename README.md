# stherb-shipping-manager

WooCommerce shipping enhancement plugin for:
- dynamic Standard/Express handling
- country restriction rules
- ETA display at checkout
- subtotal-based pricing behavior

## What this plugin does

This plugin extends WooCommerce shipping rates by:
- keeping existing shipping price thresholds and free-shipping logic
- dynamically detecting Express shipping from WooCommerce zone methods
- renaming display labels to `Standard` and `Express`
- adding delivery ETA text to shipping labels
- blocking shipping to restricted countries with a clear notice

## Implemented features

### 1) Dynamic Express detection from WooCommerce

Express is not hardcoded to a specific method id.

The plugin inspects available package rates and uses WooCommerce zone method configuration to identify which rate is Express:
- checks method instance title (zone configuration)
- matches `express` keyword (with `dhl` fallback)
- keeps compatibility with WooCommerce shipping zones

Main hook:
- `woocommerce_package_rates`

Core helper:
- `stherb_rate_is_express()`

### 2) Middle East shipping suspension

Shipping is blocked for these 15 countries:
- BH, EG, IR, IQ, IL, JO, KW, LB, OM, QA, SA, SY, TR, AE, YE

Behavior:
- destination country is detected from package destination (with customer fallback)
- if restricted, all shipping rates are removed for that package
- customer sees notice:
  - `Shipping to this destination is temporarily unavailable due to logistics restrictions.`

Hooks:
- `woocommerce_package_rates`
- `woocommerce_no_shipping_available_html`
- `woocommerce_cart_no_shipping_available_html`

### 3) Shipping type wording

Displayed shipping labels are normalized to:
- `Standard`
- `Express`

Free-shipping labels:
- `Standard - FREE`
- `Express - FREE`

### 4) Delivery time logic

Standard ETA remains based on existing zone mapping.

Express ETA is dynamically derived from Standard ETA:
- `express_min = max(1, standard_min - 4)`
- `express_max = max(express_min, standard_max - 2)`

Example:
- Standard: `Estimated 7-14 business days`
- Express: `Estimated 3-12 business days`

Main hook:
- `woocommerce_cart_shipping_method_full_label`

## Pricing behavior (unchanged logic)

Current subtotal thresholds remain:
- Standard:
  - subtotal >= 100 -> cost = 0, label = `Standard - FREE`
  - subtotal < 100 -> cost = 10, label = `Standard`
- Express:
  - subtotal >= 200 -> cost = 0, label = `Express - FREE`
  - subtotal < 200 -> keep WooCommerce configured Express cost

## Auto-selection behavior

Auto-selection logic remains threshold-based:
- subtotal >= 200 -> auto-select Express
- subtotal >= 100 and < 200 -> auto-select Standard

## File structure

- `stehrb-shipping-manager.php`
  - plugin bootstrap, includes all modules
- `includes/zones.php`
  - country to zone mapping
- `includes/eta.php`
  - base ETA text by zone
- `includes/pricing.php`
  - shipping cost and label adjustments
- `includes/autoselect.php`
  - auto-select shipping method and render ETA in checkout label
- `includes/shipping-utils.php`
  - shared helpers (rate classification, zone method title lookup, ETA conversion, country checks)
- `includes/restrictions.php`
  - restricted-country block and no-shipping notice

## Technical notes

- Express detection is based on active WooCommerce zone method configuration and available package rates.
- Restriction is a hard block (returns no rates) for restricted countries.
- ETA is added at render time in shipping full label filter.
