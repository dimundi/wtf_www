<?php
defined('ABSPATH') || exit;

function wtfc_export_meta_query($status) {
    $query = [['key' => '_wtfc_digital_access', 'value' => 'yes']];
    if ($status === 'new') $query[] = ['key' => '_wtfc_exported_at', 'compare' => 'NOT EXISTS'];
    if ($status === 'exported') $query[] = ['key' => '_wtfc_exported_at', 'compare' => 'EXISTS'];
    return $query;
}

require_once __DIR__ . '/pdf-cards.php';

function wtfc_export_codes($ids, $all_new = false, $allow_repeat = false) {
    if (!current_user_can('manage_woocommerce')) throw new RuntimeException('Brak uprawnień.');
    // Serialize exports so two requests cannot claim the same unexported codes.
    $lock = '_wtfc_export_lock';
    if (!add_option($lock, time(), '', false)) throw new RuntimeException('Inny eksport jest w trakcie. Spróbuj ponownie za chwilę.');
    try {
        if ($all_new) {
            $ids = get_posts(['post_type' => 'shop_coupon', 'post_status' => 'publish', 'fields' => 'ids',
                'posts_per_page' => -1, 'orderby' => ['date' => 'ASC', 'ID' => 'ASC'],
                'meta_query' => wtfc_export_meta_query('new')]);
        }
        $ids = array_values(array_unique(array_filter(array_map('absint', $ids))));
        $coupons = [];
        foreach ($ids as $id) {
            $coupon = new WC_Coupon($id);
            if (!$coupon->get_id() || get_post_status($id) !== 'publish' || $coupon->get_meta('_wtfc_digital_access') !== 'yes') {
                throw new RuntimeException('Wybrano nieprawidłowy kupon.');
            }
            if ($coupon->get_meta('_wtfc_exported_at') && !$allow_repeat) {
                throw new RuntimeException('Wybrane kody były już eksportowane. Zaznacz zgodę na ponowny eksport albo wybierz niewyeksportowane.');
            }
            $coupons[] = $coupon;
        }
        $pdf = wtfc_codes_pdf($coupons);
        foreach ($coupons as $coupon) {
            // Preserve first export time on deliberate repeated exports.
            if (!$coupon->get_meta('_wtfc_exported_at')) {
                $coupon->update_meta_data('_wtfc_exported_at', time());
                $coupon->save_meta_data();
            }
        }
        return $pdf;
    } finally {
        delete_option($lock);
    }
}

add_action('admin_post_wtfc_export', static function () {
    if (!current_user_can('manage_woocommerce')) wp_die('Brak uprawnień.', '', ['response' => 403]);
    check_admin_referer('wtfc_export');
    if (!class_exists('WC_Coupon')) wp_die('Włącz WooCommerce.');
    $ids = isset($_POST['coupon_ids']) && is_array($_POST['coupon_ids']) ? $_POST['coupon_ids'] : [];
    $single = isset($_POST['single']) && is_scalar($_POST['single']) ? absint($_POST['single']) : 0;
    if ($single) $ids = [$single];
    $all_new = !$single && isset($_POST['export_scope']) && $_POST['export_scope'] === 'all_new';
    try {
        if (headers_sent()) throw new RuntimeException('Nie można wysłać PDF. Odśwież panel i spróbuj ponownie.');
        $pdf = wtfc_export_codes($ids, $all_new, !empty($_POST['allow_repeat']));
    } catch (Throwable $error) {
        wp_die(esc_html($error->getMessage()), 'Eksport PDF', ['back_link' => true]);
    }
    while (ob_get_level()) ob_end_clean();
    nocache_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="wtf-kody-' . gmdate('Ymd-His') . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
});
