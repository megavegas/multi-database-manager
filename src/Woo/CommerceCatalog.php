<?php
/**
 * مالکیت جدول‌های ووکامرس — جداسازی حرفه‌ای بر اساس جدول، نه پست‌تایپ.
 *
 * پست، متا، ترم و کاربر روی دامنهٔ هسته می‌مانند تا JOIN فروشگاه نشکند.
 * جدول‌های اختصاصی ووکامرس، HPOS و Action Scheduler به دامنهٔ commerce می‌روند.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine\Woo;

final class CommerceCatalog
{
    /**
     * پسوند جدول بدون پیشوند سایت.
     *
     * @return string[]
     */
    public static function suffixes()
    {
        return array(
            'woocommerce_sessions',
            'woocommerce_api_keys',
            'woocommerce_attribute_taxonomies',
            'woocommerce_downloadable_product_permissions',
            'woocommerce_order_items',
            'woocommerce_order_itemmeta',
            'woocommerce_tax_rates',
            'woocommerce_tax_rate_locations',
            'woocommerce_shipping_zones',
            'woocommerce_shipping_zone_locations',
            'woocommerce_shipping_zone_methods',
            'woocommerce_payment_tokens',
            'woocommerce_payment_tokenmeta',
            'woocommerce_log',
            'wc_webhooks',
            'wc_product_meta_lookup',
            'wc_tax_rate_classes',
            'wc_reserved_stock',
            'wc_product_download_directories',
            'wc_order_stats',
            'wc_order_product_lookup',
            'wc_order_tax_lookup',
            'wc_order_coupon_lookup',
            'wc_admin_notes',
            'wc_admin_note_actions',
            'wc_customer_lookup',
            'wc_category_lookup',
            'wc_rate_limits',
            'wc_product_attributes_lookup',
            'wc_download_log',
            'wc_orders',
            'wc_order_addresses',
            'wc_order_operational_data',
            'wc_orders_meta',
            'actionscheduler_actions',
            'actionscheduler_claims',
            'actionscheduler_groups',
            'actionscheduler_logs',
        );
    }

    public static function isCommerceTable($table)
    {
        $table = strtolower((string) $table);
        $table = str_replace(array('`', '"', '[', ']'), '', $table);
        if (strpos($table, '.') !== false) {
            $parts = explode('.', $table);
            $table = end($parts);
        }

        if (preg_match('/(?:^|\d_)(wc_|woocommerce_|actionscheduler_)/', $table)) {
            return true;
        }

        foreach (self::suffixes() as $suffix) {
            if ($table === $suffix || substr($table, -strlen('_' . $suffix)) === '_' . $suffix) {
                return true;
            }
        }

        return false;
    }

    /**
     * جدول‌هایی که معمولاً با posts جوین می‌شوند.
     *
     * @return string[]
     */
    public static function joinSensitiveSuffixes()
    {
        return array(
            'wc_product_meta_lookup',
            'wc_product_attributes_lookup',
            'wc_order_product_lookup',
            'woocommerce_order_items',
            'woocommerce_order_itemmeta',
        );
    }
}
