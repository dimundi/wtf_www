<?php
if (!defined('ABSPATH')) exit;

function wtf_shop_blackfrog($products, $search='') {
    if(!function_exists('wtfp_active')||!wtfp_active((int)get_option('wtfp_blackfrog_action'))){echo '<div class="bf-empty"><h2>Akcja BlackFrog jest nieaktywna</h2><p>Sprawdź pozostałe produkty w sklepie.</p></div>';return;}
    $banner=(int)get_option('wtfb_blackfrog_banner');
    $image=$banner?(int)get_post_meta($banner,'_wtfb_horizontal',true):0;
    echo '<div class="shop-blackfrog">';
    echo '<header class="bf-hero"><h2 class="screen-reader-text">BlackFrog</h2>';
    if($image) {
        $mobile=(int)get_post_meta($banner,'_wtfb_vertical',true);
        echo '<a href="#bf-offers"><picture>';
        if($mobile) echo '<source media="(max-width:700px)" srcset="'.esc_url(wp_get_attachment_url($mobile)).'">';
        echo wp_get_attachment_image($image,'full',false,['class'=>'bf-hero-image','alt'=>'BlackFrog — Upoluj swoją grę. Do 6 grudnia. Sprawdź oferty poniżej.']).'</picture></a>';
    }
    else echo '<h2>BlackFrog</h2><p>Upoluj swoją grę.</p>';
    echo '</header>';
    if(!$products) {
        echo '<div class="bf-empty" id="bf-offers"><h2>'.($search?'Brak pasujących ofert':'Oferty BlackFrog już wkrótce').'</h2><p>'.($search?'Zmień wyszukiwaną nazwę produktu.':'Przygotowujemy dla Ciebie okazje. Zajrzyj tu ponownie.').'</p></div></div>';
        return;
    }
    $featured=array_values(array_filter($products,fn($p)=>$p->get_meta('_wtf_promotion_featured')==='yes'));
    if(!$featured) $featured=array_slice($products,0,2);
    echo '<section class="bf-featured" id="bf-offers"><h2>Upoluj okazję</h2><div class="shop-products">';
    foreach($featured as $product) wtf_shop_card($product);
    echo '</div></section>';
    $featured_ids=array_map(fn($p)=>$p->get_id(),$featured);
    $groups=[];
    foreach($products as $product) {
        if(in_array($product->get_id(),$featured_ids,true))continue;
        $groups[wtf_shop_product_term($product,'wtf_product_game')?:'pozostale'][]=$product;
    }
    $games=wtf_shop_games();
    foreach($groups as $slug=>$items) {
        echo '<section class="bf-group"><h2>'.esc_html($games[$slug]??'Pozostałe okazje').'</h2><div class="shop-products">';
        foreach($items as $product) wtf_shop_card($product);
        echo '</div></section>';
    }
    echo '</div>';
}
