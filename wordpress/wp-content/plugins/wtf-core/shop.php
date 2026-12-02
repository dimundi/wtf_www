<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/shop-blackfrog.php';

function wtf_shop_local_url($url) {
    if(!is_string($url)) return $url;
    $host=wp_parse_url($url,PHP_URL_HOST);
    if(!in_array($host,['whatthefrog.pl','www.whatthefrog.pl','localhost'],true)) return $url;
    $path=wp_parse_url($url,PHP_URL_PATH) ?: '/';
    if (function_exists('wtf_product_path_replacements')) {
        $paths=wtf_product_path_replacements();
        $path=$paths[trailingslashit($path)]??$path;
        if (in_array(trailingslashit($path),$paths,true)) {
            $query=wp_parse_url($url,PHP_URL_QUERY); $fragment=wp_parse_url($url,PHP_URL_FRAGMENT);
            return home_url($path).($query?'?'.$query:'').($fragment?'#'.$fragment:'');
        }
    }
    $map=get_option('wtf_shop_import_map',[]);
    if($path!=='/sklep/' && empty($map['paths'][$path])) return $url;
    $query=wp_parse_url($url,PHP_URL_QUERY); $fragment=wp_parse_url($url,PHP_URL_FRAGMENT);
    return home_url($path).($query?'?'.$query:'').($fragment?'#'.$fragment:'');
}
// Adresy zakupów w istniejących blokach pozostają edytowalne w bazie.
add_filter('render_block',function($html){
    return preg_replace_callback('~href=(["\'])(https?://(?:www\.)?whatthefrog\.pl/[^"\']*)\1~',fn($m)=>'href='.$m[1].esc_url(wtf_shop_local_url(html_entity_decode($m[2],ENT_QUOTES,'UTF-8'))).$m[1],$html);
},20);

function wtf_shop_games() {
    $games=[];
    foreach(get_terms(['taxonomy'=>'wtf_product_game','hide_empty'=>true]) as $term) $games[$term->slug]=$term->name;
    return $games;
}

function wtf_shop_card($product,$layout='card',$introduction='') {
    $game=wtf_shop_product_term($product,'wtf_product_game');
    $games=wtf_shop_games();
    $kind=wtf_shop_product_term($product,'wtf_product_kind');
    $gifts=[];
    if($kind==='zestaw'&&$product->get_meta('_wtf_bundle_single_image')!=='yes')foreach(wtf_bundle_items($product) as $item){
        $gift_id=(int)($item['product_id']??0);
        if(!$gift_id||$gift_id===$product->get_id())continue;
        $gift=wc_get_product($gift_id);
        if($gift&&$gift->get_status()==='publish'&&(!empty($item['is_gift'])||wtf_shop_product_term($gift,'wtf_product_kind')==='akcesorium'))$gifts[]=['product'=>$gift,'quantity'=>max(1,(int)($item['quantity']??1)),'is_gift'=>!empty($item['is_gift'])];
    }
    $has_gift=!empty($gifts);
    $labels=['zestaw'=>'Kup w zestawie','podstawka'=>'Podstawka','dodatek'=>'Dodatek','akcesorium'=>'Akcesorium'];
    ?>
    <article class="shop-card shop-card--<?php echo esc_attr($layout); ?><?php echo $layout==='bundle'?' shop-card--base':''; ?>">
      <?php if($has_gift): ?><div class="shop-bundle-visual"><?php endif; ?>
      <a class="shop-card-image" href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo $product->get_image('medium_large',['loading'=>'lazy','alt'=>$product->get_name(),'sizes'=>$layout==='base'?'(max-width: 700px) 85vw, 450px':'(max-width: 650px) 40vw, 320px']); ?><?php if($product->is_on_sale())echo apply_filters('woocommerce_sale_flash','<span class="onsale">Promocja!</span>',get_post($product->get_id()),$product); ?></a>
        <?php if($has_gift): ?>
        <a class="shop-bundle-gift" href="<?php echo esc_url($product->get_permalink().($product->get_meta('_wtf_product_editorial')==='yes'?'#product-description':'#product-details-description')); ?>">
          <?php if(!array_filter($gifts,fn($entry)=>!$entry['is_gift'])): ?><strong class="shop-bundle-gift-badge">GRATIS</strong><?php endif; ?>
          <span class="shop-bundle-gift-art<?php echo count($gifts)>1?' has-multiple':''; ?>"><?php foreach($gifts as $entry): $gift=$entry['product']; ?><span class="shop-bundle-gift-item"><?php echo $gift->get_image('woocommerce_thumbnail',['loading'=>'lazy','alt'=>$gift->get_name(),'sizes'=>'140px']); ?><?php if($entry['quantity']>1): ?><span class="shop-gift-quantity"><?php echo esc_html($entry['quantity']); ?> szt.</span><?php endif; ?></span><?php endforeach; ?></span>
        </a>
        </div>
        <?php endif; ?>
      <div class="shop-card-copy"><span class="shop-kind"><?php echo esc_html($labels[$kind]??($games[$game]??'WTF')); ?></span>
        <h3><a href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo esc_html($product->get_name()); ?></a></h3>
        <?php if($introduction): ?><p class="shop-base-intro"><?php echo esc_html($introduction); ?></p><?php endif; ?>
        <?php $presentation_id=(int)$product->get_meta('_wtf_presentation_page_id'); if($presentation_id && get_post_type($presentation_id)==='page' && get_post_status($presentation_id)==='publish'): ?><p class="shop-presentation"><a href="<?php echo esc_url(get_permalink($presentation_id)); ?>">Poznaj <?php echo esc_html($product->get_name()); ?></a></p><?php endif; ?>
        <div class="shop-card-bottom"><span class="shop-price"><?php echo wp_kses_post($product->get_price_html()); ?></span><a class="shop-add" href="<?php echo esc_url($product->add_to_cart_url()); ?>" rel="nofollow" aria-label="<?php echo esc_attr($product->add_to_cart_description()); ?>"><?php echo esc_html($product->add_to_cart_text()); ?></a></div>
      </div>
    </article>
    <?php
}

function wtf_shop_game($products,$a,$game) {
    $groups=['podstawka'=>[],'zestaw'=>[],'dodatek'=>[],'akcesorium'=>[],'pozostale'=>[]];
    foreach($products as $product) { $kind=wtf_shop_product_term($product,'wtf_product_kind'); $groups[isset($groups[$kind])?$kind:'pozostale'][]=$product; }
    $labels=['zestaw'=>'Kup w zestawie','podstawka'=>'Podstawka','dodatek'=>'Dodatki','akcesorium'=>'Akcesoria','pozostale'=>'Pozostałe'];
    ?>
    <section class="shop-game" aria-label="Oferta gry">
      <nav class="shop-game-nav" aria-label="Sekcje oferty"><?php foreach($groups as $key=>$items): if(!$items)continue; ?><a href="#<?php echo esc_attr($game.'-'.$key); ?>"><?php echo esc_html($labels[$key]); ?><span><?php echo count($items); ?></span></a><?php endforeach; ?></nav>
      <div class="shop-game-offer<?php echo !empty($groups['zestaw'])&&!empty($groups['podstawka'])?' has-bundle-comparison':''; ?>">
        <?php foreach($groups as $key=>$items): if(!$items)continue; ?>
        <section class="shop-game-section shop-section--<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($game.'-'.$key); ?>" <?php if($key==='zestaw'): ?>aria-label="Zestawy"<?php else: ?>aria-labelledby="<?php echo esc_attr($game.'-title-'.$key); ?>"<?php endif; ?>>
          <?php if($key!=='zestaw'): ?>
          <header class="shop-game-section-heading"><span><?php echo $key==='zestaw'?'ZESTAW':($key==='podstawka'?'01':($key==='dodatek'?'02':($key==='akcesorium'?'03':'04'))); ?></span><h2 id="<?php echo esc_attr($game.'-title-'.$key); ?>"><?php echo esc_html($labels[$key]); ?></h2></header>
          <?php endif; ?>
          <div class="<?php echo $key==='podstawka'?'shop-base-products':($key==='akcesorium'?'shop-accessories':'shop-products'); ?>">
          <?php foreach($items as $product) wtf_shop_card($product,$key==='zestaw'?'bundle':($key==='podstawka'?'base':($key==='akcesorium'?'accessory':'card')),$key==='zestaw'?wp_strip_all_tags($product->get_short_description()):($key==='podstawka'&&$game==='elekt'?$a['elektBaseDescription']:'')); ?>
          </div>
        </section>
        <?php endforeach; ?>
      </div>
    </section>
    <?php
}

function wtf_shop_render($a=[]) {
    if(!function_exists('wc_get_products')) return '';
    $a=array_merge(wtf_core_schema()['shop']['defaults'],$a);
    if(!(defined('REST_REQUEST')&&REST_REQUEST)) {
        foreach(parse_blocks(get_post_field('post_content',wc_get_page_id('shop'))) as $block) if($block['blockName']==='wtf/shop') $a=array_merge($a,$block['attrs']);
    }
    $rawGame=$_GET['game']??$_GET['world']??'';
    $selected=is_string($rawGame)?sanitize_title(wp_unslash($rawGame)):'';
    $search=sanitize_text_field(wp_unslash($_GET['search']??''));
    $order=sanitize_key($_GET['sort']??'menu_order');
    $allowed=['menu_order','price','price-desc','title']; if(!in_array($order,$allowed,true)) $order='menu_order';
    if($selected) $order='menu_order';
    $args=['status'=>'publish','visibility'=>'catalog','limit'=>-1,'stock_status'=>['instock','onbackorder'],'orderby'=>'menu_order','order'=>'ASC'];
    if(is_product_category()) $args['category']=[get_queried_object()->slug];
    if(is_product_tag()) $args['tag']=[get_queried_object()->slug];
    $products=wc_get_products($args);
    $games=wtf_shop_games();
    $products=array_values(array_filter($products,fn($p)=>(!$selected||($selected==='blackfrog'?(function_exists('wtfp_product_active')&&wtfp_product_active($p,(int)get_option('wtfp_blackfrog_action'))):wtf_shop_product_term($p,'wtf_product_game')===$selected))&&(!$search||mb_stripos($p->get_name().' '.wp_strip_all_tags($p->get_short_description()),$search)!==false)));
    if($order!=='menu_order') usort($products,function($a,$b)use($order){
        if($order==='title') return strnatcasecmp($a->get_name(),$b->get_name());
        $result=(float)$a->get_price()<=>(float)$b->get_price(); return $order==='price-desc'?-$result:$result;
    });
    $section_labels=['podstawka'=>'Podstawka','zestaw'=>'Kup w zestawie','dodatek'=>'Dodatki','akcesorium'=>'Akcesoria','pozostale'=>'Pozostałe'];
    $section_keys=[];
    if(in_array($selected,['elekt','kurzolaki','tsukuyumi'],true)) {
        foreach($products as $product) {
            $kind=wtf_shop_product_term($product,'wtf_product_kind');
            $section_keys[isset($section_labels[$kind])?$kind:'pozostale']=true;
        }
    }
    ob_start(); ?>
    <div class="wrap shop-page <?php echo $selected?'has-game':''; ?> <?php echo $section_keys?'has-section-select':''; ?>">
      <header class="shop-heading"><span class="eyebrow"><?php echo esc_html($a['eyebrow']); ?></span><h1><?php echo esc_html($a['title']); ?></h1><p><?php echo esc_html($a['description']); ?></p></header>
      <?php woocommerce_output_all_notices(); ?>
      <div class="shop-browser">
        <div class="shop-sidebar">
        <form id="shop-filters" class="shop-filters" action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" method="get" data-shop-filters>
          <h2>Wybierz grę</h2><div class="shop-filter-buttons">
          <?php foreach(((function_exists('wtfp_active')&&wtfp_active((int)get_option('wtfp_blackfrog_action')))?['blackfrog'=>'BlackFrog']:[])+[''=>'Wszystkie']+$games as $slug=>$label): ?><label class="shop-world <?php echo $selected===$slug?'active':''; ?>"><input type="radio" name="game" value="<?php echo esc_attr($slug); ?>" <?php checked($selected,$slug); ?>><span class="shop-world-label"><?php echo esc_html($label); ?></span></label><?php endforeach; ?>
          </div><label for="shop-search">Szukaj produktu</label><div class="shop-search-field"><input id="shop-search" type="search" name="search" value="<?php echo esc_attr($search); ?>" placeholder="Nazwa produktu"><button type="submit" class="shop-search-submit" aria-label="Szukaj produktu"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></button></div>
        </form>
        <?php $banner_html=shortcode_exists('wtf_banner')?do_shortcode('[wtf_banner miejsce="sklep" forma="pionowa"]'):''; if($banner_html): ?><aside class="shop-banner-slot" aria-label="Aktualności wydawnictwa"><?php echo $banner_html; ?></aside><?php endif; ?>
        </div>
        <section class="shop-results" aria-label="Produkty"><div class="shop-results-toolbar">
          <?php if(isset($games[$selected])): ?><h2 class="shop-game-preview-title"><?php echo esc_html($games[$selected]); ?></h2><?php endif; ?>
          <p class="shop-results-count"><?php echo count($products); ?> produktów</p>
          <?php if($section_keys): ?><select class="shop-section-select" aria-label="Sekcja oferty"><?php foreach($section_labels as $key=>$label): if(!isset($section_keys[$key]))continue; ?><option value="#<?php echo esc_attr($selected.'-'.$key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select><?php endif; ?>
          <?php if(!$selected): ?><div class="shop-sort"><label for="shop-sort">Sortowanie</label><select id="shop-sort" name="sort" form="shop-filters"><?php foreach(['menu_order'=>'Polecane','price'=>'Cena rosnąco','price-desc'=>'Cena malejąco','title'=>'Nazwa A–Z'] as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>" <?php selected($order,$key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></div><?php endif; ?>
        </div>
        <?php
        $grouped=in_array($selected,['elekt','kurzolaki','tsukuyumi'],true);
        if($selected==='blackfrog') wtf_shop_blackfrog($products,$search);
        if($grouped && $products) wtf_shop_game($products,$a,$selected);
        $others=$grouped||$selected==='blackfrog'?[]:$products;
        if($others): ?>
          <div class="shop-products"><?php foreach($others as $product)wtf_shop_card($product); ?></div>
        <?php endif; ?>
        <?php if(!$products&&$selected!=='blackfrog'): ?><p>Nie znaleziono produktów. Zmień filtry lub wyszukiwanie.</p><?php endif; ?></section>
      </div>
    </div>
    <?php return ob_get_clean();
}
