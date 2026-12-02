<?php
defined('ABSPATH') || exit;

function wtfc_redemption_url() {
    return function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('wtfcode-redeem') : home_url('/odbierz-kod/');
}

function wtfc_prefill_code($value) {
    if (!is_string($value)) return '';
    $value = trim(wp_unslash($value));
    return preg_match('/^[a-zA-Z0-9-]{1,100}$/D', $value) ? strtoupper($value) : '';
}

function wtfc_login_context() {
    return isset($_GET['wtfc_return']) || !empty($_POST['wtfc_return']) || (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('wtfcode-redeem'));
}

add_filter('woocommerce_get_query_vars', static function ($vars) {
    $vars['wtfcode-redeem'] = 'zrealizuj-kod';
    return $vars;
});
add_filter('woocommerce_endpoint_wtfcode-redeem_title', static function () { return 'Zrealizuj kod'; });
add_action('woocommerce_account_wtfcode-redeem_endpoint', static function () {
    echo do_shortcode('[wtf_codes_redeem]');
});

function wtfc_setup_redemption_page() {
    $id = (int) get_option('wtfc_redemption_page_id');
    if ($id && get_post($id)) return $id;
    $existing = get_page_by_path('odbierz-kod');
    if ($existing) {
        if (!has_shortcode($existing->post_content, 'wtf_codes_redeem')) return new WP_Error('occupied', 'Adres odbierz-kod jest już zajęty.');
        $id = $existing->ID;
    } else {
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Odbierz produkt',
            'post_name' => 'odbierz-kod', 'post_content' => '<!-- wp:shortcode -->[wtf_codes_redeem]<!-- /wp:shortcode -->'], true);
        if (is_wp_error($id)) return $id;
        if (function_exists('pll_set_post_language')) pll_set_post_language($id, 'pl');
    }
    update_option('wtfc_redemption_page_id', $id, false);
    return $id;
}

function wtfc_record_redemption($order_id) {
    $order = wc_get_order($order_id);
    if (!$order || !$order->is_paid()) return;
    foreach ($order->get_coupon_codes() as $code) {
        $coupon = new WC_Coupon($code);
        if ($coupon->get_meta('_wtfc_digital_access') === 'yes' && !$coupon->get_meta('_wtfc_redeemed_order')) {
            $coupon->update_meta_data('_wtfc_redeemed_order', $order_id);
            $date = $order->get_date_paid() ?: $order->get_date_completed();
            $coupon->update_meta_data('_wtfc_redeemed_at', $date ? $date->getTimestamp() : time());
            $coupon->save_meta_data();
        }
    }
}
add_action('woocommerce_order_status_completed', 'wtfc_record_redemption', 20);
add_action('woocommerce_order_status_processing', 'wtfc_record_redemption', 20);

add_filter('woocommerce_coupon_error', static function ($message, $code, $coupon) {
    return $coupon instanceof WC_Coupon && $coupon->get_meta('_wtfc_digital_access') === 'yes'
        ? 'Kod jest nieważny lub stracił ważność.' : $message;
}, 10, 3);

function wtfc_backfill_redemption_dates() {
    $ids = get_posts(['post_type' => 'shop_coupon', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1,
        'meta_query' => [
            ['key' => '_wtfc_digital_access', 'value' => 'yes'],
            ['key' => '_wtfc_redeemed_order', 'compare' => 'EXISTS'],
            ['key' => '_wtfc_redeemed_at', 'compare' => 'NOT EXISTS'],
        ]]);
    foreach ($ids as $id) {
        $coupon = new WC_Coupon($id);
        $order = wc_get_order((int) $coupon->get_meta('_wtfc_redeemed_order'));
        $date = $order ? ($order->get_date_paid() ?: $order->get_date_completed()) : null;
        if ($date) {
            $coupon->update_meta_data('_wtfc_redeemed_at', $date->getTimestamp());
            $coupon->save_meta_data();
        }
    }
}

// Completed redemption remains consumed even if WooCommerce restores its usage counter.
add_filter('woocommerce_coupon_is_valid', static function ($valid, $coupon, $discounts) {
    if ($coupon->get_meta('_wtfc_digital_access') !== 'yes') return $valid;
    $redeemed = (int) $coupon->get_meta('_wtfc_redeemed_order');
    $object = $discounts->get_object();
    if ($redeemed && !($object instanceof WC_Order && $object->get_id() === $redeemed)) return false;
    return $valid;
}, 10, 3);

function wtfc_redeem_code($code, $user_id) {
    if (!$user_id || $user_id !== get_current_user_id()) throw new RuntimeException('Zaloguj się, aby odebrać produkt.');
    $code = wc_format_coupon_code(trim($code));
    $id = wc_get_coupon_id_by_code($code);
    if (!$id) throw new InvalidArgumentException('Kod jest nieważny lub stracił ważność.');
    $lock = '_wtfc_redeem_lock_' . $id;
    if (!add_option($lock, time(), '', false)) throw new RuntimeException('Kod jest nieważny lub stracił ważność.');
    $order = null;
    try {
        $coupon = new WC_Coupon($id);
        $products = $coupon->get_product_ids();
        if ($coupon->get_meta('_wtfc_digital_access') !== 'yes' || $coupon->get_meta('_wtfc_redeemed_order') || count($products) !== 1 || $coupon->get_discount_type() !== 'percent' || (float) $coupon->get_amount() !== 100.0) {
            throw new InvalidArgumentException('Kod jest nieważny lub stracił ważność.');
        }
        $product = wc_get_product($products[0]);
        if (!$product || !$product->is_type('simple') || !$product->is_virtual() || !$product->is_downloadable() || !$product->get_downloads() || $product->get_status() !== 'publish') {
            throw new InvalidArgumentException('Kod jest nieważny lub stracił ważność.');
        }
        $customer = new WC_Customer($user_id);
        $order = wc_create_order(['customer_id' => $user_id, 'created_via' => 'wtf_codes']);
        if (is_wp_error($order)) { $order = null; throw new RuntimeException('Nie udało się utworzyć zamówienia. Spróbuj ponownie.'); }
        $order->set_address($customer->get_billing(), 'billing');
        if (!$order->get_billing_email()) $order->set_billing_email(get_userdata($user_id)->user_email);
        $order->add_product($product, 1);
        $order->calculate_totals();
        $result = $order->apply_coupon($coupon);
        if (is_wp_error($result)) throw new InvalidArgumentException('Kod jest nieważny lub stracił ważność.');
        $order->calculate_totals();
        if ((float) $order->get_total() !== 0.0) throw new RuntimeException('Kod jest nieważny lub stracił ważność.');
        $fresh = new WC_Coupon($id);
        if ($fresh->get_usage_limit() && $fresh->get_usage_count() + $fresh->get_data_store()->get_tentative_usage_count($id) > $fresh->get_usage_limit()) {
            throw new RuntimeException('Kod jest nieważny lub stracił ważność.');
        }
        $order->update_status('completed', 'Odbiór produktu cyfrowego przez WTF Kody.');
        return $order->get_id();
    } catch (Throwable $error) {
        if ($order instanceof WC_Order && !$order->is_paid()) {
            $order->update_status('cancelled');
            $order->delete(true);
        }
        throw $error;
    } finally {
        delete_option($lock);
    }
}

add_action('template_redirect', static function () {
    $page_id = (int) get_option('wtfc_redemption_page_id');
    $legacy = $page_id && is_page($page_id);
    $account = function_exists('is_account_page') && is_account_page() && is_wc_endpoint_url('wtfcode-redeem');
    if (!$legacy && !$account) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    header('Referrer-Policy: no-referrer');
    if ($legacy && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        $args = [];
        foreach (['odebrano', 'blad'] as $key) {
            if (isset($_GET[$key]) && is_scalar($_GET[$key])) $args[$key] = absint($_GET[$key]);
        }
        $prefill = wtfc_prefill_code($_GET['kod'] ?? '');
        if ($prefill !== '') $args['kod'] = $prefill;
        wp_safe_redirect(add_query_arg($args, wtfc_redemption_url()), 302);
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['wtfc_redeem'])) return;
    if (!is_user_logged_in()) { wp_safe_redirect(wtfc_redemption_url()); exit; }
    $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce']) ? wp_unslash($_POST['_wpnonce']) : '';
    if (!wp_verify_nonce($nonce, 'wtfc_redeem')) wp_die('Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.', '', ['response' => 403]);
    $user_id = get_current_user_id();
    $key = 'wtfc_attempts_' . $user_id;
    $attempts = (int) get_transient($key);
    try {
        if ($attempts >= 15) throw new InvalidArgumentException('Zbyt wiele prób. Spróbuj ponownie za 10 minut.');
        set_transient($key, $attempts + 1, 10 * MINUTE_IN_SECONDS);
        $code = isset($_POST['code']) && is_string($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';
        if (strlen($code) > 100 || !$code) throw new InvalidArgumentException('Wpisz kod z karty.');
        $order_id = wtfc_redeem_code($code, $user_id);
        wp_safe_redirect(add_query_arg('odebrano', $order_id, wtfc_redemption_url()));
    } catch (Throwable $error) {
        $message = $error instanceof InvalidArgumentException || $error instanceof RuntimeException ? $error->getMessage() : 'Nie udało się odebrać produktu. Spróbuj ponownie lub skontaktuj się z wydawnictwem.';
        set_transient('wtfc_error_' . $user_id, $message, 5 * MINUTE_IN_SECONDS);
        wp_safe_redirect(add_query_arg('blad', '1', wtfc_redemption_url()));
    }
    exit;
});

add_action('woocommerce_login_form_start', static function () {
    if (wtfc_login_context()) echo '<p class="wtfcode-login-message">Zaloguj się lub załóż konto, aby zrealizować kod i&nbsp;odebrać produkt.</p>';
});
add_action('woocommerce_login_form_end', static function () {
    if (!wtfc_login_context()) return;
    $code = wtfc_prefill_code($_GET['kod'] ?? ($_POST['wtfc_login_code'] ?? ''));
    echo '<input type="hidden" name="wtfc_return" value="1">';
    echo '<input type="hidden" name="wtfc_login_code" value="' . esc_attr($code) . '">';
});
add_filter('woocommerce_login_redirect', static function ($url) {
    if (empty($_POST['wtfc_return'])) return $url;
    $code = wtfc_prefill_code($_POST['wtfc_login_code'] ?? '');
    return $code !== '' ? add_query_arg('kod', $code, wtfc_redemption_url()) : wtfc_redemption_url();
});
add_filter('woocommerce_account_menu_items', static function ($items) {
    $logout = $items['customer-logout'] ?? null;
    unset($items['customer-logout']);
    $items['wtfcode-redeem'] = 'Zrealizuj kod';
    if ($logout) $items['customer-logout'] = $logout;
    return $items;
});
add_action('wp_enqueue_scripts', static function () {
    $page_id = (int) get_option('wtfc_redemption_page_id');
    if (($page_id && is_page($page_id)) || (function_exists('is_account_page') && is_account_page() && is_wc_endpoint_url('wtfcode-redeem'))) {
        wp_enqueue_style('wtfcode-redemption', plugins_url('../assets/redemption.css', __FILE__), [], '0.4.3');
    }
});

add_shortcode('wtf_codes_redeem', static function () {
    ob_start(); ?>
    <section class="wtfcode-redeem" aria-labelledby="wtfcode-heading">
        <h2 id="wtfcode-heading">Zrealizuj kod</h2>
        <p>Masz kod z&nbsp;pudełka lub od wydawnictwa? Wpisz go tutaj, aby dodać produkt cyfrowy do swojego konta.</p>
        <?php if (!function_exists('wc_get_page_permalink')): ?>
            <p>Odbiór kodów jest chwilowo niedostępny. Spróbuj ponownie później.</p>
        <?php elseif (!is_user_logged_in()): ?>
            <div class="wtfcode-panel"><h2>Najpierw zaloguj się na konto</h2><p>Zaloguj się lub załóż konto, aby odebrać produkt. Po zalogowaniu wrócisz tutaj.</p>
            <a class="wtfcode-button" href="<?php echo esc_url(add_query_arg('wtfc_return', '1', wc_get_page_permalink('myaccount'))); ?>">Zaloguj się lub załóż konto</a></div>
        <?php else:
            $order_id = isset($_GET['odebrano']) && is_scalar($_GET['odebrano']) ? absint($_GET['odebrano']) : 0;
            $order = $order_id ? wc_get_order($order_id) : false;
            if ($order && $order->get_customer_id() === get_current_user_id() && $order->get_created_via() === 'wtf_codes' && $order->is_paid()): ?>
                <div class="wtfcode-panel" role="status"><h2>Produkt jest już na Twoim koncie</h2><p>Odbiór zakończony. Pliki znajdziesz w&nbsp;zakładce „Pliki do pobrania”.</p><a class="wtfcode-button" href="<?php echo esc_url(wc_get_account_endpoint_url('downloads')); ?>">Przejdź do plików do pobrania</a></div>
            <?php else:
                $error = isset($_GET['blad']) ? get_transient('wtfc_error_' . get_current_user_id()) : false;
                if ($error) echo '<p class="wtfcode-error" role="alert">' . esc_html($error) . '</p>'; ?>
                <form class="wtfcode-panel" method="post" action="<?php echo esc_url(wtfc_redemption_url()); ?>">
                    <?php wp_nonce_field('wtfc_redeem'); ?>
                    <label for="wtfcode-code">Twój kod</label>
                    <input id="wtfcode-code" name="code" required maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="wtfcode-hint" value="<?php echo esc_attr(wtfc_prefill_code($_GET['kod'] ?? '')); ?>">
                    <p id="wtfcode-hint">Wpisz cały kod razem z&nbsp;myślnikami. Wielkość liter nie ma znaczenia.</p>
                    <button class="wtfcode-button" name="wtfc_redeem" value="1">Odbierz produkt</button>
                </form>
            <?php endif;
        endif; ?>
    </section>
    <?php return ob_get_clean();
});
