<?php
/**
 * Plugin Name: WTF Kody
 * Description: Panel kodów odbioru produktów cyfrowych WooCommerce.
 * Version: 0.5.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: wtf_codes
 */

defined('ABSPATH') || exit;

add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

require_once __DIR__ . '/includes/coupons.php';
require_once __DIR__ . '/includes/redemption.php';
register_activation_hook(__FILE__, 'wtfc_setup_redemption_page');
require_once __DIR__ . '/includes/export.php';
require_once __DIR__ . '/includes/admin.php';
