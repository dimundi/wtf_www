<?php
if (!defined('ABSPATH')) exit;

add_action('woocommerce_product_options_general_product_data', function () {
    global $product_object;
    if (!$product_object) return;
    echo '<div class="options_group">';
    wp_nonce_field('wtf_game_offer', 'wtf_game_offer_nonce');
    woocommerce_wp_checkbox([
        'id'=>'_wtf_game_featured', 'label'=>'Wyróżnij na stronie gry',
        'value'=>$product_object->get_meta('_wtf_game_featured'),
        'description'=>'Oferta na stronie gry z pola „Gra”. Nazwa, grafika, krótki opis i cena pochodzą z produktu. Jeśli wyróżnisz kilka ofert tej gry, pokażemy ostatnio wybraną dostępną.',
    ]);
    echo '</div>';
});

function wtf_game_offer_save($id) {
    if (!current_user_can('edit_post', $id) || empty($_POST['wtf_game_offer_nonce']) || !is_string($_POST['wtf_game_offer_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wtf_game_offer_nonce'])), 'wtf_game_offer')) return;
    $enabled = isset($_POST['_wtf_game_featured']);
    if ($enabled && get_post_meta($id, '_wtf_game_featured', true) !== 'yes') update_post_meta($id, '_wtf_game_featured_since', time());
    update_post_meta($id, '_wtf_game_featured', $enabled ? 'yes' : 'no');
}
add_action('woocommerce_process_product_meta', 'wtf_game_offer_save', 30);

/** Oferta wybierana przez istniejącą klasyfikację „Gra”, bez ID produktów w stronie. */
function wtf_game_offer_product($game) {
    if (!function_exists('wc_get_product') || !$game || !taxonomy_exists('wtf_product_game')) return null;
    $ids = get_posts([
        'post_type'=>'product', 'post_status'=>'publish', 'posts_per_page'=>-1,
        'fields'=>'ids', 'suppress_filters'=>false,
        'tax_query'=>[['taxonomy'=>'wtf_product_game', 'field'=>'slug', 'terms'=>sanitize_title($game)]],
        'meta_query'=>[['key'=>'_wtf_game_featured', 'value'=>'yes']],
        'orderby'=>'ID', 'order'=>'DESC',
    ]);
    usort($ids, static function ($a, $b) {
        $comparison = (int)get_post_meta($b, '_wtf_game_featured_since', true) <=> (int)get_post_meta($a, '_wtf_game_featured_since', true);
        return $comparison ?: ($b <=> $a);
    });
    foreach ($ids as $id) {
        $product = wc_get_product($id);
        if ($product && $product->is_visible() && $product->is_in_stock() && $product->is_purchasable()) return $product;
    }
    return null;
}

add_action('wp_enqueue_scripts', function () {
    $post = get_post();
    if ($post && has_shortcode($post->post_content, 'wtf_game_offer')) {
        wp_enqueue_style('wtf-game-offer', get_theme_file_uri('assets/game-offer.css'), ['wtf-blocks'], filemtime(get_theme_file_path('assets/game-offer.css')));
    }
});

add_shortcode('wtf_game_offer', function ($attributes) {
    $attributes = shortcode_atts(['game'=>''], $attributes, 'wtf_game_offer');
    $product = wtf_game_offer_product(sanitize_title($attributes['game']));
    if (!$product) return '';
    $description = $product->get_short_description();
    $url = $product->get_permalink();
    ob_start(); ?>
    <section class="wtf-game-offer wrap" aria-label="Wyróżniona oferta gry">
        <div class="wtf-game-offer-image"><?php echo $product->get_image('large', ['loading'=>'lazy', 'sizes'=>'(max-width:700px) calc(100vw - 80px), 550px']); ?></div>
        <div class="wtf-game-offer-copy">
            <span class="wtf-game-offer-label"><?php echo $product->is_on_sale() ? 'AKTUALNA PROMOCJA' : 'WYRÓŻNIONA OFERTA'; ?></span>
            <h2><?php echo esc_html($product->get_name()); ?></h2>
            <?php if ($description): ?><div class="wtf-game-offer-description"><?php echo wpautop(wp_kses_post($description)); ?></div><?php endif; ?>
            <div class="wtf-game-offer-price"><?php echo wp_kses_post($product->get_price_html()); ?></div>
            <a class="dust-button wtf-game-offer-button" href="<?php echo esc_url($url); ?>">Zobacz ofertę</a>
        </div>
    </section>
    <?php return ob_get_clean();
});
