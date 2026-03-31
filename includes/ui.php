<?php
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', 'stherb_enqueue_shipping_ui', 30);
function stherb_enqueue_shipping_ui() {
    if (is_admin()) return;
    if (!function_exists('is_checkout') || !function_exists('is_cart')) return;
    if (!is_checkout() && !is_cart()) return;

    wp_register_style('stherb-shipping-ui', false, [], '1.2.0');
    wp_enqueue_style('stherb-shipping-ui');
    wp_add_inline_style('stherb-shipping-ui', stherb_get_shipping_card_css());

    add_action('wp_footer', 'stherb_output_shipping_card_js', 99);
}

function stherb_get_shipping_card_css() {
    return '
    /* ============================================================
       Stherb Shipping Cards v1.2
       Fix: uses injected .stherb-radio-dot (real DOM element)
            instead of label::before, so <br> + ETA render correctly.
       Compatible: WooCommerce default, CartFlows, Astro, any theme.
    ============================================================ */

    /* --- Shipping cell --- */
    .woocommerce-checkout .woocommerce-checkout-review-order-table tr.shipping td,
    .woocommerce-cart table.shop_table tr.shipping td,
    body[class*="cartflows"] .woocommerce-checkout-review-order-table tr.shipping td,
    body[class*="cartflows"] table.shop_table tr.shipping td,
    .wcf-embed-checkout-form tr.shipping td,
    #wcf-embed-checkout-form tr.shipping td {
        text-align: left !important;
        vertical-align: top !important;
        padding: 10px 0 !important;
    }

    /* --- List reset --- */
    ul#shipping_method {
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 10px !important;
        width: 100% !important;
    }

    /* --- Card --- */
    ul#shipping_method > li {
        margin: 0 !important;
        list-style: none !important;
        border: 2px solid #e5e7eb !important;
        border-radius: 14px !important;
        background: #fff !important;
        cursor: pointer !important;
        transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease !important;
        display: flex !important;
        align-items: flex-start !important;
        gap: 14px !important;
        padding: 18px 22px !important;
        box-sizing: border-box !important;
        position: relative !important;
        width: 100% !important;
    }

    ul#shipping_method > li:hover {
        border-color: #9fcfb6 !important;
    }

    ul#shipping_method > li.stherb-card-selected {
        border-color: #2f7a57 !important;
        box-shadow: 0 0 0 3px rgba(47, 122, 87, .10) !important;
        background: #f2fbf6 !important;
    }

    @supports selector(:has(*)) {
        ul#shipping_method > li:has(input[type="radio"]:checked) {
            border-color: #2f7a57 !important;
            box-shadow: 0 0 0 3px rgba(47, 122, 87, .10) !important;
            background: #f2fbf6 !important;
        }
    }

    /* --- Hide native radio (kept in DOM for WC/accessibility) --- */
    ul#shipping_method > li input[type="radio"] {
        position: absolute !important;
        opacity: 0 !important;
        width: 1px !important;
        height: 1px !important;
        pointer-events: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* --- Custom radio dot (real DOM element injected by JS) --- */
    ul#shipping_method > li .stherb-radio-dot {
        flex-shrink: 0 !important;
        margin-top: 2px !important;
        width: 18px !important;
        height: 18px !important;
        border-radius: 50% !important;
        border: 2px solid #d1d5db !important;
        background: #fff !important;
        box-sizing: border-box !important;
        transition: border-color .18s, background .18s, box-shadow .18s !important;
        display: block !important;
    }

    ul#shipping_method > li.stherb-card-selected .stherb-radio-dot,
    ul#shipping_method > li:has(input[type="radio"]:checked) .stherb-radio-dot {
        border-color: #2f7a57 !important;
        background: #2f7a57 !important;
        box-shadow: inset 0 0 0 4px #fff !important;
    }

    /* --- Label as block — fills remaining card space --- */
    ul#shipping_method > li label {
        display: block !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        cursor: pointer !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        position: static !important;
        left: auto !important;
        top: auto !important;
        transform: none !important;
        text-indent: 0 !important;
        white-space: normal !important;
        text-align: left !important;
        line-height: 1.5 !important;
        word-break: normal !important;
        overflow-wrap: break-word !important;
        color: inherit !important;
        font-size: inherit !important;
    }

    /* Remove any theme pseudo-element overrides */
    ul#shipping_method > li label::before,
    ul#shipping_method > li label::after {
        content: none !important;
        display: none !important;
    }

    /* --- Price --- */
    ul#shipping_method > li label .woocommerce-Price-amount,
    ul#shipping_method > li label .amount {
        float: none !important;
        display: inline !important;
        font-weight: 700 !important;
        white-space: nowrap !important;
    }

    /* --- ETA — always on its own line below the method name --- */
    ul#shipping_method > li label .stherb-eta {
        display: block !important;
        margin-top: 4px !important;
        color: #6b7480 !important;
        font-size: 0.85em !important;
        font-weight: 400 !important;
        line-height: 1.4 !important;
        white-space: normal !important;
    }
    ';
}

function stherb_output_shipping_card_js() {
    if (!is_checkout() && !is_cart()) return;
    ?>
    <script>
    (function () {
        'use strict';

        /**
         * Inject .stherb-radio-dot, sync selected class, bind click.
         * Called on init and after every WooCommerce AJAX re-render.
         */
        function updateCards() {
            document.querySelectorAll('ul#shipping_method > li').forEach(function (li) {
                var radio = li.querySelector('input[type="radio"]');
                if (!radio) return;

                // Inject custom radio dot if not already present
                if (!li.querySelector('.stherb-radio-dot')) {
                    var dot = document.createElement('span');
                    dot.className = 'stherb-radio-dot';
                    // Insert after the hidden <input> (first visible child)
                    li.insertBefore(dot, li.firstElementChild
                        ? li.firstElementChild.nextSibling
                        : null);
                }

                // Sync selected class
                if (radio.checked) {
                    li.classList.add('stherb-card-selected');
                } else {
                    li.classList.remove('stherb-card-selected');
                }

                // Bind whole-card click (once per element)
                if (!li.dataset.stherbBound) {
                    li.dataset.stherbBound = '1';
                    li.addEventListener('click', function (e) {
                        var r = li.querySelector('input[type="radio"]');
                        if (!r || r.checked) return;
                        r.checked = true;
                        r.dispatchEvent(new Event('change', { bubbles: true }));
                        if (typeof jQuery !== 'undefined') jQuery(r).trigger('change');
                    });
                }
            });
        }

        function syncSelectedOnly() {
            document.querySelectorAll('ul#shipping_method > li').forEach(function (li) {
                var radio = li.querySelector('input[type="radio"]');
                if (!radio) return;
                li.classList.toggle('stherb-card-selected', radio.checked);
            });
        }

        function bindWooCommerceEvents() {
            if (typeof jQuery === 'undefined') return;
            jQuery(document).on(
                'updated_shipping_method updated_checkout wc_fragment_refresh',
                function () { setTimeout(updateCards, 150); }
            );
        }

        // MutationObserver for CartFlows / dynamic re-renders
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    for (var j = 0; j < mutations[i].addedNodes.length; j++) {
                        var node = mutations[i].addedNodes[j];
                        if (node.nodeType !== 1) continue;
                        if (
                            node.id === 'shipping_method' ||
                            (node.querySelector && node.querySelector('ul#shipping_method'))
                        ) {
                            updateCards();
                            return;
                        }
                    }
                }
            }).observe(document.body, { childList: true, subtree: true });
        }

        // Sync on radio change (keyboard navigation)
        document.addEventListener('change', function (e) {
            if (e.target && e.target.name && e.target.name.indexOf('shipping_method') !== -1) {
                syncSelectedOnly();
            }
        });

        // Init
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                updateCards();
                bindWooCommerceEvents();
            });
        } else {
            updateCards();
            bindWooCommerceEvents();
        }
    })();
    </script>
    <?php
}
