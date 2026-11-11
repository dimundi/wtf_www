<?php
if (!defined('ABSPATH')) { exit; }
if (empty($wtf_order) || !get_current_user_id() || (int)$wtf_order->get_customer_id()!==get_current_user_id() || !$wtf_order->is_download_permitted()) { return; }
$available=array_values(array_filter(wc_get_customer_available_downloads(get_current_user_id()),static fn($file)=>(int)$file['order_id']===$wtf_order->get_id()));
if (!$available) { return; }
?>
<section class="woocommerce-order-downloads">
    <h3 class="wtf-order-section-title">Do pobrania</h3>
    <table class="woocommerce-table shop_table">
        <thead><tr><th>Produkt</th><th>Pliki</th><th>Dostęp do</th><th></th></tr></thead>
        <tbody>
        <?php foreach (wtf_download_groups($available) as $files):
            $first=$files[0];
            $expirations=array_unique(array_column($files,'access_expires'));
            $anchor='wtf-download-product-'.absint($first['product_id']).'-order-'.absint($first['order_id']);
            $url=wc_get_account_endpoint_url('downloads').'#'.$anchor;
        ?>
            <tr>
                <td><?php echo esc_html($first['product_name']); ?></td>
                <td><?php echo count($files); ?></td>
                <td><?php echo count($expirations)!==1?'Terminy przy plikach':($first['access_expires']?esc_html(date_i18n('d.m.Y',strtotime($first['access_expires']))):'Bezterminowo'); ?></td>
                <td><a class="button" href="<?php echo esc_url($url); ?>">Przejdź do plików</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
