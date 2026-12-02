<?php
defined('ABSPATH') || exit;

function wtfc_create_codes($product_id, $quantity) {
    $product = wc_get_product($product_id);
    if (!$product || !$product->is_type('simple') || !$product->is_virtual() || !$product->is_downloadable() || !$product->get_downloads() || $product->get_status() !== 'publish' || !current_user_can('edit_post', $product_id)) {
        throw new InvalidArgumentException('Wybierz dostępny produkt cyfrowy.');
    }
    if (!is_int($quantity) || $quantity < 1 || $quantity > 1000) {
        throw new InvalidArgumentException('Podaj liczbę kodów od 1 do 1000.');
    }
    $created = [];
    try {
        for ($i = 0; $i < $quantity; $i++) {
            do {
                $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
                $raw = '';
                for ($character = 0; $character < 13; $character++) {
                    $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                $code = substr($raw, 0, 3) . '-' . substr($raw, 3, 5) . '-' . substr($raw, 8, 5);
            } while (wc_get_coupon_id_by_code($code));
            $coupon = new WC_Coupon();
            $coupon->set_code($code);
            $coupon->set_discount_type('percent');
            $coupon->set_amount(100);
            $coupon->set_product_ids([$product_id]);
            $coupon->set_usage_limit(1);
            $coupon->set_limit_usage_to_x_items(1);
            $coupon->set_date_expires(null);
            $coupon->update_meta_data('_wtfc_digital_access', 'yes');
            $coupon->save();
            $created[] = $coupon->get_id();
        }
    } catch (Throwable $error) {
        // Do not leave a partial set after an ordinary save failure.
        foreach ($created as $id) {
            (new WC_Coupon($id))->delete(true);
        }
        throw $error;
    }
    return $created;
}
