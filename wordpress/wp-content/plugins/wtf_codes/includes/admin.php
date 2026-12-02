<?php
defined('ABSPATH') || exit;

add_action('admin_menu', static function () {
    add_menu_page('WTF Kody', 'WTF Kody', 'manage_woocommerce', 'wtf_codes', 'wtfc_admin_page', 'dashicons-tickets-alt', 58);
});

add_filter('custom_menu_order', '__return_true');
add_filter('menu_order', static function ($items) {
    if (!is_array($items) || !in_array('wtf_codes', $items, true) || !in_array('edit.php?post_type=wtfp_action', $items, true)) return $items;
    $items = array_values(array_diff($items, ['wtf_codes']));
    $position = array_search('edit.php?post_type=wtfp_action', $items, true);
    array_splice($items, $position + 1, 0, ['wtf_codes']);
    return $items;
}, 100);

function wtfc_admin_url($tab = 'generator') {
    return add_query_arg(['page' => 'wtf_codes', 'tab' => $tab], admin_url('admin.php'));
}

function wtfc_products() {
    if (!function_exists('wc_get_products')) return [];
    return array_filter(wc_get_products([
        'type' => 'simple', 'status' => 'publish', 'downloadable' => true,
        'virtual' => true, 'limit' => -1, 'orderby' => 'name', 'order' => 'ASC',
    ]), static function ($product) {
        return count($product->get_downloads()) > 0 && current_user_can('edit_post', $product->get_id());
    });
}

add_action('admin_post_wtfc_generate', static function () {
    if (!current_user_can('manage_woocommerce')) wp_die('Brak uprawnień.', '', ['response' => 403]);
    check_admin_referer('wtfc_generate');
    $product_id = isset($_POST['product_id']) && is_scalar($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) && is_scalar($_POST['quantity']) ? filter_var($_POST['quantity'], FILTER_VALIDATE_INT) : false;
    $valid = false;
    foreach (wtfc_products() as $product) {
        if ($product->get_id() === $product_id) $valid = true;
    }
    if (!$valid || $quantity === false || $quantity < 1 || $quantity > 1000) {
        wp_safe_redirect(add_query_arg('notice', 'invalid', wtfc_admin_url()));
        exit;
    }
    update_user_meta(get_current_user_id(), '_wtfc_batch_draft', [
        'product_id' => $product_id, 'quantity' => $quantity,
    ]);
    try {
        $ids = wtfc_create_codes($product_id, $quantity);
        wp_safe_redirect(add_query_arg(['notice' => 'created', 'count' => count($ids)], wtfc_admin_url('codes')));
    } catch (Throwable $error) {
        wp_safe_redirect(add_query_arg('notice', 'failed', wtfc_admin_url()));
    }
    exit;
});

function wtfc_admin_page() {
    if (!current_user_can('manage_woocommerce')) return;
    $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key($_GET['tab']) : 'generator';
    $tabs = ['generator' => 'Generator', 'codes' => 'Kody', 'help' => 'Pomoc'];
    if (!isset($tabs[$tab])) $tab = 'generator';
    ?>
    <div class="wrap">
        <h1>WTF Kody</h1>
        <p>Kody odbioru produktów cyfrowych WooCommerce.</p>
        <nav class="nav-tab-wrapper" aria-label="Zakładki WTF Kody">
            <?php foreach ($tabs as $key => $label): ?>
                <a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(wtfc_admin_url($key)); ?>" <?php if ($tab === $key) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if (!function_exists('wc_get_products')): ?>
            <div class="notice notice-warning inline"><p>Włącz WooCommerce, aby wybierać produkty. Pomoc jest dostępna poniżej.</p></div>
        <?php endif; ?>
        <?php if ($tab === 'help') { wtfc_help(); }
        elseif ($tab === 'codes') { wtfc_codes_list(); } else { wtfc_generator(); } ?>
    </div>
    <?php
}

function wtfc_generator() {
    $draft = wp_parse_args((array) get_user_meta(get_current_user_id(), '_wtfc_batch_draft', true), [
        'product_id' => 0, 'quantity' => 10,
    ]);
    $products = wtfc_products();
    $notice = isset($_GET['notice']) && is_string($_GET['notice']) ? sanitize_key($_GET['notice']) : '';
    if ($notice === 'failed') echo '<div class="notice notice-error inline"><p>Nie udało się utworzyć kodów. Spróbuj ponownie.</p></div>';
    if ($notice === 'invalid') echo '<div class="notice notice-error inline"><p>Wybierz dostępny produkt i&nbsp;podaj liczbę kodów od 1 do 1000.</p></div>';
    ?>
    <h2>Ustawienia kodów</h2>
    <p>Wybierz produkt i&nbsp;liczbę kodów, a&nbsp;następnie wygeneruj kupony.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="wtfc_generate">
        <?php wp_nonce_field('wtfc_generate'); ?>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><label for="wtfc-product">Produkt cyfrowy</label></th><td>
                <select id="wtfc-product" name="product_id" required style="max-width:100%;width:420px">
                    <option value="">Wybierz produkt</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo esc_attr($product->get_id()); ?>" <?php selected($draft['product_id'], $product->get_id()); ?>><?php echo esc_html($product->get_name() . ' (#' . $product->get_id() . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description">Opublikowane produkty proste, wirtualne, z&nbsp;co najmniej jednym plikiem do pobrania.</p>
                <?php if (!$products): ?><p>Brak dostępnych produktów spełniających te warunki.</p><?php endif; ?>
            </td></tr>
            <tr><th scope="row"><label for="wtfc-quantity">Liczba kodów</label></th><td>
                <input class="small-text" type="number" id="wtfc-quantity" name="quantity" min="1" max="1000" required value="<?php echo esc_attr($draft['quantity']); ?>">
                <p class="description">Od 1 do 1000 kodów jednocześnie.</p>
            </td></tr>
        </table>
        <h3>Zasady kuponów</h3>
        <p>100% rabatu na jedną sztukę wybranego produktu. Każdy kod bezterminowy, do jednokrotnego wykorzystania.</p>
        <p>Kupon działa w&nbsp;koszyku oraz na stronie odbioru. Po skutecznym odbiorze produktu kod pozostaje zużyty również po anulowaniu zamówienia.</p>
        <p><a href="<?php echo esc_url(wtfc_redemption_url()); ?>">Otwórz stronę odbioru kodu</a></p>
        <?php submit_button('Generuj kody', 'primary', 'submit', true, $products ? [] : ['disabled' => 'disabled']); ?>
        <p class="description">Przycisk tworzy rzeczywiste kupony WooCommerce. Znajdziesz je w&nbsp;zakładce „Kody”.</p>
    </form>
    <?php
}

add_filter('posts_clauses', static function ($clauses, $query) {
    $sort = $query->get('wtfc_date_sort');
    $keys = ['redeemed' => '_wtfc_redeemed_at', 'exported' => '_wtfc_exported_at'];
    if (!is_string($sort) || !isset($keys[$sort])) return $clauses;
    global $wpdb;
    $direction = $query->get('order') === 'ASC' ? 'ASC' : 'DESC';
    $clauses['join'] .= $wpdb->prepare(" LEFT JOIN (SELECT post_id, MAX(CAST(meta_value AS UNSIGNED)) AS timestamp_value FROM {$wpdb->postmeta} WHERE meta_key = %s GROUP BY post_id) AS wtfc_sort_dates ON {$wpdb->posts}.ID = wtfc_sort_dates.post_id", $keys[$sort]);
    // Missing dates stay visible and sort last in both directions.
    $clauses['orderby'] = "CASE WHEN wtfc_sort_dates.timestamp_value IS NULL THEN 1 ELSE 0 END ASC, wtfc_sort_dates.timestamp_value $direction, {$wpdb->posts}.ID $direction";
    return $clauses;
}, 10, 2);

function wtfc_date_heading($label, $column, $sort, $ascending, $status) {
    $active = $column === $sort;
    $url = add_query_arg(['orderby' => $column, 'order' => $active && !$ascending ? 'asc' : 'desc', 'export_status' => $status], wtfc_admin_url('codes'));
    echo '<th scope="col"' . ($active ? ' aria-sort="' . ($ascending ? 'ascending' : 'descending') . '"' : '') . '><a href="' . esc_url($url) . '">' . esc_html($label . ($active ? ($ascending ? ' ↑' : ' ↓') : '')) . '</a></th>';
}

function wtfc_codes_list() {
    if (!class_exists('WC_Coupon')) return;
    wtfc_backfill_redemption_dates();
    $sort = isset($_GET['orderby']) && is_string($_GET['orderby']) ? sanitize_key($_GET['orderby']) : 'created';
    if (!in_array($sort, ['created', 'redeemed', 'exported'], true)) $sort = 'created';
    $ascending = isset($_GET['order']) && is_string($_GET['order']) && strtolower($_GET['order']) === 'asc';
    $order = $ascending ? 'ASC' : 'DESC';
    $page = isset($_GET['paged']) && is_scalar($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
    $status = isset($_GET['export_status']) && is_string($_GET['export_status']) ? sanitize_key($_GET['export_status']) : '';
    if (!in_array($status, ['new', 'exported'], true)) $status = '';
    $query = new WP_Query([
        'post_type' => 'shop_coupon', 'post_status' => 'publish',
        'meta_query' => wtfc_export_meta_query($status),
        'posts_per_page' => 50, 'paged' => $page, 'orderby' => ['date' => $order, 'ID' => $order],
        'order' => $order, 'wtfc_date_sort' => $sort,
    ]);
    $count = isset($_GET['count']) && is_scalar($_GET['count']) ? absint($_GET['count']) : 0;
    if (isset($_GET['notice']) && $_GET['notice'] === 'created') {
        echo '<div class="notice notice-success inline"><p>Utworzono kodów: ' . esc_html($count) . '.</p></div>';
    }
    ?>
    <h2>Kody</h2>
    <p>Kupony wygenerowane przez WTF Kody. Wszystkie są bezterminowe. Łącznie: <?php echo esc_html($query->found_posts); ?>.</p>
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="wtf_codes"><input type="hidden" name="tab" value="codes">
        <input type="hidden" name="order" value="<?php echo esc_attr(strtolower($order)); ?>">
        <input type="hidden" name="orderby" value="<?php echo esc_attr($sort); ?>">
        <label for="wtfc-export-status">Eksport</label>
        <select id="wtfc-export-status" name="export_status">
            <option value="">Wszystkie</option><option value="new" <?php selected($status, 'new'); ?>>Niewyeksportowane</option><option value="exported" <?php selected($status, 'exported'); ?>>Wyeksportowane</option>
        </select>
        <?php submit_button('Filtruj', 'secondary', 'filter', false); ?>
    </form>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:16px">
    <input type="hidden" name="action" value="wtfc_export">
    <?php wp_nonce_field('wtfc_export'); ?>
    <p><button class="button button-primary" name="export_scope" value="selected">Eksportuj zaznaczone do PDF</button>
    <button class="button" name="export_scope" value="all_new">Eksportuj wszystkie niewyeksportowane do PDF</button></p>
    <p><label><input type="checkbox" name="allow_repeat" value="1"> Zezwól na ponowny eksport wcześniej wyeksportowanych kodów.</label></p>
    <p class="description">Po utworzeniu PDF kody zostaną oznaczone jako wyeksportowane. Zapisz pobrany plik. Odśwież listę po pobraniu, aby zobaczyć aktualny status.</p>
    <table class="widefat striped">
        <thead><tr><td class="check-column"><input type="checkbox" aria-label="Zaznacz wszystkie kody na tej stronie" onclick="this.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(input => input.checked = this.checked)"></td><th scope="col">Kod</th><th scope="col">Produkt</th><?php wtfc_date_heading('Data utworzenia', 'created', $sort, $ascending, $status); wtfc_date_heading('Data realizacji', 'redeemed', $sort, $ascending, $status); wtfc_date_heading('Data eksportu', 'exported', $sort, $ascending, $status); ?><th scope="col">PDF</th></tr></thead>
        <tbody>
        <?php foreach ($query->posts as $post):
            $coupon = new WC_Coupon($post->ID);
            $names = [];
            foreach ($coupon->get_product_ids() as $id) {
                $product = wc_get_product($id);
                $names[] = $product ? $product->get_name() : 'Usunięty produkt (#' . $id . ')';
            }
            $created = $coupon->get_date_created();
            ?>
            <tr><th scope="row" class="check-column"><input type="checkbox" name="coupon_ids[]" value="<?php echo esc_attr($coupon->get_id()); ?>" aria-label="<?php echo esc_attr('Wybierz kod ' . $coupon->get_code()); ?>"></th><td><a href="<?php echo esc_url(get_edit_post_link($coupon->get_id())); ?>"><code><?php echo esc_html(strtoupper($coupon->get_code())); ?></code></a></td><td><?php echo esc_html(implode(', ', $names)); ?></td><td><?php echo esc_html($created ? wp_date('d.m.Y H:i:s', $created->getTimestamp()) : '—'); ?></td><td><?php $redeemed_at = (int) $coupon->get_meta('_wtfc_redeemed_at'); echo $redeemed_at ? esc_html(wp_date('d.m.Y H:i:s', $redeemed_at)) : ''; ?></td><td><?php $exported_at = (int) $coupon->get_meta('_wtfc_exported_at'); echo $exported_at ? esc_html(wp_date('d.m.Y H:i:s', $exported_at)) : ''; ?></td><td><button class="button" name="single" value="<?php echo esc_attr($coupon->get_id()); ?>">Eksportuj PDF</button></td></tr>
        <?php endforeach; ?>
        <?php if (!$query->posts): ?><tr><td colspan="7">Brak kodów spełniających wybrane kryteria.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </form>
    <?php
    echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post((string) paginate_links([
        'base' => add_query_arg(['orderby' => $sort, 'order' => strtolower($order), 'export_status' => $status, 'paged' => '%#%'], wtfc_admin_url('codes')),
        'format' => '', 'current' => $page, 'total' => $query->max_num_pages,
    ])) . '</div></div>';
}

function wtfc_help() {
    ?>
    <h2>Do czego służy WTF Kody?</h2>
    <p>Wtyczka ma ułatwiać przekazywanie produktów cyfrowych, np. albumu muzycznego, za pomocą jednorazowych kodów.</p>
    <h3>Co działa teraz?</h3>
    <p>W&nbsp;zakładce „Generator” wybierz produkt i&nbsp;liczbę kodów, następnie kliknij „Generuj kody”. Kupony pojawią się w&nbsp;zakładce „Kody” i&nbsp;można ich od razu użyć w&nbsp;koszyku WooCommerce.</p>
    <h3>Czy kody mają termin ważności?</h3>
    <p>Kody są bezterminowe, aby można je było wkładać do pudełek bez ustalania daty odbioru produktu. Każdy kod jest do jednego użycia.</p>
    <h3>Jak znajdę wcześniej utworzone kody?</h3>
    <p>Lista pokazuje wszystkie kody wtyczki oraz datę i&nbsp;godzinę ich utworzenia. Kliknij nagłówek daty utworzenia, realizacji lub eksportu, aby sortować według wybranej daty. Puste pole oznacza brak daty. Nie musisz nadawać nazw ani wpisywać dat.</p>
    <h3>Jak będzie wyglądało wydawanie kodów?</h3>
    <p>Wybierzesz produkt i&nbsp;wygenerujesz wybraną liczbę kodów. Każdy kod będzie zwykłym kuponem WooCommerce, dającym 100% rabatu na jedną sztukę wskazanego produktu, do jednego użycia.</p>
    <h3>Jak odbiorca otrzyma produkt?</h3>
    <p>Odbiorca może użyć kuponu w&nbsp;koszyku albo wejść na stronę odbioru, zalogować się i&nbsp;wpisać kod. Powstanie darmowe zamówienie, a&nbsp;pliki znajdzie w&nbsp;„Moje konto → Pliki do pobrania”. Link jest dostępny również w&nbsp;menu konta jako „Zrealizuj kod”.</p>
    <p><a href="<?php echo esc_url(wtfc_redemption_url()); ?>">Strona odbioru kodu</a> — jej adres jest dodawany do eksportowanego PDF.</p>
    <p>Adres dla QR może mieć parametr <code>?kod=XXX-XXXXX-XXXXX</code>. Kod uzupełni się w&nbsp;formularzu i&nbsp;przejdzie przez logowanie. Dopiero przycisk „Odbierz produkt” zużywa kupon. Po rejestracji należy ponownie otworzyć link lub zeskanować QR.</p>
    <h3>Czy wykorzystany kod wróci do puli?</h3>
    <p>Kod po skutecznej realizacji pozostaje wykorzystany, również po późniejszym anulowaniu zamówienia. Samo wpisanie kodu lub porzucenie koszyka nie zużywa go.</p>
    <h3>Jak wyeksportować kody do PDF?</h3>
    <p>W&nbsp;zakładce „Kody” wybierz filtr „Niewyeksportowane”. Możesz eksportować pojedynczy kod, zaznaczone kody albo wszystkie niewyeksportowane, także spoza bieżącej strony. PDF A4 zawiera sześć karteczek na stronie: nazwę produktu, indywidualny QR z&nbsp;kodem w&nbsp;linku, ten sam adres tekstem oraz kod do ręcznego wpisania. Drukuj w&nbsp;skali 100%.</p>
    <p>Utworzenie PDF oznacza kody jako wyeksportowane, niezależnie od tego, czy klient już je zrealizował. Przeglądarka nie potwierdza zapisu pliku na dysku. Jeśli potrzebujesz pobrać go ponownie, zaznacz zgodę na ponowny eksport. Data pierwszego eksportu pozostanie zachowana.</p>
    <h3>A&nbsp;ulotki i&nbsp;QR?</h3>
    <p>Pierwszy wzór karteczek z&nbsp;QR jest dostępny w&nbsp;eksporcie PDF. QR uzupełnia kod w&nbsp;formularzu, także po logowaniu; odbiorca zatwierdza odbiór przyciskiem. Docelowy materiał i&nbsp;warianty naklejek lub kartek ustalimy osobno.</p>
    <?php
}
