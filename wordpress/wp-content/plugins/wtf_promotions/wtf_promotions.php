<?php
/**
 * Plugin Name: WTF Promocje
 * Description: Akcje promocyjne, zbiorczy wybór produktów, ceny i harmonogram WooCommerce.
 * Version: 0.1.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/quantity.php';

function wtfp_timezone() { return new DateTimeZone('Europe/Warsaw'); }
function wtfp_dates($id) {
    return [(int)get_post_meta($id,'_wtfp_start',true),(int)get_post_meta($id,'_wtfp_end',true)];
}
function wtfp_active($id, $now=null) {
    if(!$id || get_post_type($id)!=='wtfp_action' || get_post_status($id)!=='publish' || get_post_meta($id,'_wtfp_enabled',true)!=='yes') return false;
    [$start,$end]=wtfp_dates($id); $now=$now??time();
    return $start>0 && $end>$start && $now>=$start && $now<$end;
}
function wtfp_product_active($product, $action=0) {
    $id=(int)$product->get_meta('_wtf_promotion_id');
    $left=wtfp_remaining($id,$product->get_id());
    $prices=(array)get_post_meta($id,'_wtfp_prices',true);
    if(isset($prices[$product->get_id()]) || (float)get_post_meta($id,'_wtfp_percent',true)>0){
        $snapshot=$product->get_meta('_wtfp_snapshot');
        if(!is_array($snapshot)||($snapshot['action']??0)!==$id||($snapshot['applied']??null)!==$product->get_sale_price('edit'))return false;
    }
    return (!$action || $action===$id) && wtfp_active($id) && ($left===null || $left>0);
}
function wtfp_parse_date($value) {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',(string)$value,wtfp_timezone());
    return $d && $d->format('Y-m-d\TH:i')===$value ? $d->getTimestamp() : 0;
}
function wtfp_actions() {
    return get_posts(['post_type'=>'wtfp_action','post_status'=>'publish','numberposts'=>-1]);
}
add_action('init',function(){
    register_post_type('wtfp_action',[
        'labels'=>['name'=>'WTF Promocje','singular_name'=>'Akcja promocyjna','add_new_item'=>'Dodaj akcję','edit_item'=>'Edytuj akcję'],
        'public'=>false,'show_ui'=>true,'menu_icon'=>'dashicons-tickets-alt','supports'=>['title'],
        'capabilities'=>array_fill_keys(['edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_others_posts','edit_published_posts','delete_published_posts'],'manage_woocommerce'),'map_meta_cap'=>true,
    ]);
});
add_action('add_meta_boxes',function(){
    add_meta_box('wtfp-settings','Ustawienia i produkty akcji','wtfp_editor','wtfp_action','normal','high');
});
function wtfp_editor($post) {
    wp_nonce_field('wtfp_save','wtfp_nonce');
    $get=fn($key)=>get_post_meta($post->ID,'_wtfp_'.$key,true);
    [$start,$end]=wtfp_dates($post->ID);
    echo '<p><label><input type="checkbox" name="wtfp[enabled]" value="yes" '.checked($get('enabled'),'yes',false).'> Włącz akcję według harmonogramu</label></p>';
    echo '<p>Stan: <strong>'.esc_html(wtfp_active($post->ID)?'Aktywna':($end&&time()>=$end?'Zakończona':'Nieaktywna / zaplanowana')).'</strong>. Strefa: '.esc_html(wtfp_timezone()->getName()).'. Koniec jest wyłączny — dla całego 6 grudnia ustaw 7 grudnia, 00:00.</p>';
    foreach(['start'=>['Początek',$start],'end'=>['Koniec',$end]] as $key=>$field) echo '<p><label>'.esc_html($field[0]).' <input required type="datetime-local" name="wtfp['.$key.']" value="'.esc_attr($field[1]?wp_date('Y-m-d\TH:i',$field[1],wtfp_timezone()):'').'"></label></p>';
    echo '<p><label>Wspólny rabat (%) <input type="number" min="0" max="99" step="0.01" name="wtfp[percent]" value="'.esc_attr($get('percent')).'"></label> Puste pole: tylko przypisanie do akcji. Cena indywidualna ma pierwszeństwo.</p><p>Wpisanie indywidualnej ceny automatycznie zaznacza produkt do akcji. Odznaczenie produktu czyści jego cenę w formularzu. Zatwierdź zmiany przyciskiem „Aktualizuj”.</p>';
    echo '<p><label>Powiązany baner <select name="wtfp[banner]"><option value="0">Brak</option>';
    foreach(get_posts(['post_type'=>'wtfb_banner','post_status'=>['publish','draft'],'numberposts'=>-1]) as $banner) echo '<option value="'.$banner->ID.'" '.selected((int)$get('banner'),$banner->ID,false).'>'.esc_html($banner->post_title).'</option>';
    echo '</select></label></p><p>Zapisanie opublikowanej akcji zatwierdza ceny. Cena akcji zastępuje wcześniejszą promocję, zachowując ją do przywrócenia. Produkty innych akcji są pomijane. Wyłączenie lub zakończenie przywraca cenę sprzed akcji, o ile nie zmieniono jej ręcznie.</p>';
    echo '<p>Pula sztuk w promocji: puste pole oznacza brak limitu. Anulowanie, nieudana płatność i pełny zwrot oddają pulę. Częściowy zwrot nie odnawia jej automatycznie.</p>';
    echo '<p><button type="button" class="button" id="wtfp-select-all">Zaznacz wszystkie</button> <button type="button" class="button" id="wtfp-select-none">Odznacz wszystkie</button> <label>Gra <select id="wtfp-game"><option value="">Wszystkie</option>';
    if(taxonomy_exists('wtf_product_game')) foreach(get_terms(['taxonomy'=>'wtf_product_game','hide_empty'=>false]) as $game) echo '<option value="'.esc_attr($game->slug).'">'.esc_html($game->name).'</option>';
    echo '</select></label></p><div style="overflow:auto"><table class="widefat striped" id="wtfp-products"><thead><tr><th>Wybór</th><th>Produkt</th><th>Regularna</th><th>Aktualna</th><th>Cena akcji (opcjonalna)</th><th>Podgląd</th><th>Wyróżnij</th><th>Uwagi</th></tr></thead><tbody>';
    $prices=(array)$get('prices');
    $limits=(array)$get('limits');

    foreach(wc_get_products(['limit'=>-1,'status'=>'publish','type'=>'simple','orderby'=>'title','order'=>'ASC']) as $p) {
        $id=$p->get_id();$owner=(int)$p->get_meta('_wtf_promotion_id');$selected=$owner===$post->ID;
        $game=wp_get_object_terms($id,'wtf_product_game',['fields'=>'slugs']);
        $note=$owner&&!$selected?'Przypisany do: '.get_the_title($owner):($p->get_sale_price('edit')!==''&&!$p->get_meta('_wtfp_snapshot')?'Wcześniejsza promocja zostanie zachowana do przywrócenia':$p->get_meta('_wtfp_notice'));
        $pool=wtfp_pool($post->ID,$id);
        $quantity_field='<label style="display:block;margin-top:8px">Pula sztuk w promocji<br><input aria-label="Pula sztuk: '.esc_attr($p->get_name()).'" type="number" min="0" max="2147483647" step="1" style="width:100px" name="wtfp[limits]['.$id.']" value="'.esc_attr($limits[$id]??'').'" placeholder="Bez limitu"></label>';
        if(isset($limits[$id]))$quantity_field.='<small>Zużyte / zarezerwowane: '.(int)($pool['used']??0).'; pozostało: '.(int)wtfp_remaining($post->ID,$id).'</small>';
        echo '<tr data-game="'.esc_attr(is_wp_error($game)?'':implode(' ',$game)).'" data-regular="'.esc_attr($p->get_regular_price('edit')).'"><td><input type="checkbox" name="wtfp[products][]" value="'.$id.'" '.checked($selected,true,false).'></td><td>'.esc_html($p->get_name()).'</td><td>'.wp_kses_post(wc_price($p->get_regular_price())).'</td><td>'.wp_kses_post(wc_price($p->get_price())).'</td><td><input aria-label="Cena akcji: '.esc_attr($p->get_name()).'" type="number" min="0.01" step="0.01" style="width:100px" name="wtfp[prices]['.$id.']" value="'.esc_attr($prices[$id]??''). '">'.$quantity_field.'</td><td class="wtfp-preview"></td><td><input aria-label="Wyróżnij: '.esc_attr($p->get_name()).'" type="checkbox" name="wtfp[featured][]" value="'.$id.'" '.checked($selected&&$p->get_meta('_wtf_promotion_featured')==='yes',true,false).'></td><td>'.esc_html($note).'</td></tr>';
    }
    echo '</tbody></table></div>';
}
add_action('admin_enqueue_scripts',function(){
    $screen=get_current_screen();
    if($screen && $screen->post_type==='wtfp_action') wp_enqueue_script('wtfp-admin',plugins_url('admin.js',__FILE__),[],filemtime(__DIR__.'/admin.js'),true);
});
add_action('save_post_wtfp_action',function($id){
    if(wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('manage_woocommerce')||!isset($_POST['wtfp_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wtfp_nonce'])),'wtfp_save')) return;
    $raw=isset($_POST['wtfp'])&&is_array($_POST['wtfp'])?wp_unslash($_POST['wtfp']):[];
    $start=wtfp_parse_date(is_string($raw['start']??null)?$raw['start']:'');$end=wtfp_parse_date(is_string($raw['end']??null)?$raw['end']:'');
    if(!$start||$end<=$start) {set_transient('wtfp_error_'.get_current_user_id(),'Nie zapisano ustawień akcji: sprawdź początek i koniec.',60);return;}
    $percent_raw=is_scalar($raw['percent']??null)?wc_format_decimal($raw['percent']):'';
    if($percent_raw!==''&&((float)$percent_raw<=0||(float)$percent_raw>=100)) {set_transient('wtfp_error_'.get_current_user_id(),'Nie zapisano ustawień: rabat musi być większy od 0 i mniejszy od 100%.',60);return;}
    foreach((array)($raw['prices']??[]) as $pid=>$price) {
        if(!is_scalar($price)||$price==='')continue;
        $p=wc_get_product(absint($pid));$price=(float)wc_format_decimal($price);
        if(!$p||$price<=0||$price>=(float)$p->get_regular_price('edit')) {set_transient('wtfp_error_'.get_current_user_id(),'Nie zapisano ustawień: indywidualna cena akcji musi być dodatnia i niższa od regularnej.',60);return;}
    }
    $limits=[];
    foreach((array)($raw['limits']??[]) as $pid=>$limit){
        if($limit==='')continue;
        if(!is_scalar($limit)||!preg_match('/^\d+$/',(string)$limit)||(float)$limit>2147483647){set_transient('wtfp_error_'.get_current_user_id(),'Nie zapisano ustawień: pula sztuk musi być nieujemną liczbą całkowitą.',60);return;}
        $limits[absint($pid)]=(int)$limit;
    }
    update_post_meta($id,'_wtfp_start',$start);update_post_meta($id,'_wtfp_end',$end);
    update_post_meta($id,'_wtfp_enabled',($raw['enabled']??'')==='yes'?'yes':'no');
    $percent=is_scalar($raw['percent']??null)?wc_format_decimal($raw['percent']):'';
    update_post_meta($id,'_wtfp_percent',($percent!==''&&(float)$percent>0&&(float)$percent<100)?$percent:'');
    $banner=is_scalar($raw['banner']??null)?absint($raw['banner']):0;
    $previous=(int)get_post_meta($id,'_wtfp_banner',true);
    if($previous && $previous!==$banner && (int)get_post_meta($previous,'_wtfb_promotion_id',true)===$id)delete_post_meta($previous,'_wtfb_promotion_id');
    update_post_meta($id,'_wtfp_banner',get_post_type($banner)==='wtfb_banner'?$banner:0);
    if(get_post_type($banner)==='wtfb_banner')update_post_meta($banner,'_wtfb_promotion_id',$id);
    $ids=is_array($raw['products']??null)?array_map('absint',array_filter($raw['products'],'is_scalar')):[];
    // A price entered in a row explicitly opts that product into the action,
    // including submissions without JavaScript.
    foreach((array)($raw['prices']??[]) as $pid=>$price) {
        if(is_scalar($price)&&$price!=='')$ids[]=absint($pid);
    }
    $ids=array_values(array_unique($ids));
    $featured=is_array($raw['featured']??null)?array_map('absint',array_filter($raw['featured'],'is_scalar')):[];
    $prices=[];
    foreach(wc_get_products(['limit'=>-1,'status'=>['publish','draft','private'],'type'=>'simple']) as $p) {
        $pid=$p->get_id();$owner=(int)$p->get_meta('_wtf_promotion_id');
        if($owner && $owner!==$id)continue;
        if(in_array($pid,$ids,true)) {
            update_post_meta($pid,'_wtf_promotion_id',$id);update_post_meta($pid,'_wtf_promotion_featured',in_array($pid,$featured,true)?'yes':'no');
            if(is_scalar($raw['prices'][$pid]??null)&&$raw['prices'][$pid]!=='')$prices[$pid]=wc_format_decimal($raw['prices'][$pid]);
        } elseif($owner===$id) {delete_post_meta($pid,'_wtf_promotion_id');delete_post_meta($pid,'_wtf_promotion_featured');}
    }
    update_post_meta($id,'_wtfp_prices',$prices);
    wtfp_save_limits($id,array_intersect_key($limits,array_flip($ids)));
    wp_clear_scheduled_hook('wtfp_transition',[$id]);
    foreach([$start,$end] as $time)if($time>time())wp_schedule_single_event($time,'wtfp_transition',[$id]);
    wtfp_sync();
});
add_action('admin_notices',function(){
    $key='wtfp_error_'.get_current_user_id();$error=get_transient($key);
    if($error){delete_transient($key);echo '<div class="notice notice-error"><p>'.esc_html($error).'</p></div>';}
});

// Native WooCommerce prices: baskets, order totals, lookup tables and Omnibus see the same values.
function wtfp_sync() {
    if(!function_exists('wc_get_products'))return;
    if(!add_option('wtfp_sync_lock',time(),'','no')) {
        if((int)get_option('wtfp_sync_lock')<time()-120)delete_option('wtfp_sync_lock');
        return;
    }
    try {
        $ids=get_posts(['post_type'=>'product','post_status'=>'any','numberposts'=>-1,'fields'=>'ids','meta_query'=>['relation'=>'OR',['key'=>'_wtf_promotion_id','compare'=>'EXISTS'],['key'=>'_wtfp_snapshot','compare'=>'EXISTS']]]);
        foreach($ids as $pid) {
            $p=wc_get_product($pid);if(!$p||!$p->is_type('simple'))continue;
            $action=(int)$p->get_meta('_wtf_promotion_id');$snapshot=$p->get_meta('_wtfp_snapshot');
            $active=wtfp_active($action);$prices=(array)get_post_meta($action,'_wtfp_prices',true);$percent=(float)get_post_meta($action,'_wtfp_percent',true);
            $regular=$p->get_regular_price('edit');
            $target=$prices[$pid]??($percent>0?wc_format_decimal((float)$regular*(1-$percent/100),wc_get_price_decimals()):'');
            $left=wtfp_remaining($action,$pid);
            $valid=$active && ($left===null||$left>0) && $target!=='' && (float)$target>0 && (float)$target<(float)$regular;
            if(is_array($snapshot)&&$snapshot) {
                $current=$p->get_sale_price('edit');
                // WooCommerce may have already ended this native scheduled sale.
                $ended=$current==='' && $p->get_price('edit')===$regular;
                if($regular!==$snapshot['regular'] || (!$ended && $current!==$snapshot['applied'])) {
                    $p->delete_meta_data('_wtfp_snapshot');$p->update_meta_data('_wtfp_notice','Ręczna zmiana ceny — automatyczne zarządzanie zatrzymane.');$p->save();continue;
                }
                if(!$valid || $snapshot['action']!==$action) {
                    $from=$snapshot['from']??null;$until=$snapshot['until']??null;
                    $previous_active=$snapshot['sale']!=='' && (!$from||$from<=time()) && (!$until||$until>=time());
                    $expired=$until && $until<time();
                    $p->set_sale_price($expired?'':$snapshot['sale']);
                    $p->set_price($previous_active?$snapshot['sale']:$snapshot['regular']);
                    $p->set_date_on_sale_from($expired?null:$from);$p->set_date_on_sale_to($expired?null:$until);$p->delete_meta_data('_wtfp_snapshot');$p->save();continue;
                }
            } elseif(!$valid)continue;
            elseif($p->get_meta('_wtfp_notice') && $p->get_meta('_wtfp_notice')!=='Istniejąca promocja — nie nadpisano ceny.')continue;
            [$start,$end]=wtfp_dates($action);
            $snapshot=is_array($snapshot)&&$snapshot?$snapshot:['action'=>$action,'regular'=>$regular,'price'=>$p->get_price('edit'),'sale'=>$p->get_sale_price('edit'),'from'=>$p->get_date_on_sale_from('edit')?->getTimestamp(),'until'=>$p->get_date_on_sale_to('edit')?->getTimestamp()];
            $to=$p->get_date_on_sale_to('edit');
            if(($snapshot['applied']??null)===$target && $to && $to->getTimestamp()===$end-1)continue;
            $snapshot['applied']=$target;
            if(function_exists('wtfo_initialize'))wtfo_initialize($p);
            $p->set_sale_price($target);$p->set_price($target);$p->set_date_on_sale_from($start);$p->set_date_on_sale_to($end-1);$p->update_meta_data('_wtfp_snapshot',$snapshot);$p->delete_meta_data('_wtfp_notice');$p->save();
        }
    } finally {delete_option('wtfp_sync_lock');}
}
add_action('wp_loaded','wtfp_sync',30);
add_action('wtfp_transition','wtfp_sync');

add_action('woocommerce_product_options_general_product_data',function(){
    global $product_object;
    $options=[''=>'Brak'];foreach(wtfp_actions() as $action)$options[$action->ID]=$action->post_title;
    woocommerce_wp_select(['id'=>'_wtf_promotion_id','label'=>'Akcja promocyjna','options'=>$options,'description'=>'Ceny i terminy ustawisz w WTF Promocje.']);
    woocommerce_wp_checkbox(['id'=>'_wtf_promotion_featured','label'=>'Wyróżnij w akcji']);
    if($product_object && $product_object->get_meta('_wtfp_notice'))echo '<p class="form-field">'.esc_html($product_object->get_meta('_wtfp_notice')).'</p>';
});
add_action('woocommerce_admin_process_product_object',function($p){
    $id=is_scalar($_POST['_wtf_promotion_id']??null)?absint($_POST['_wtf_promotion_id']):0;
    $p->update_meta_data('_wtf_promotion_id',get_post_type($id)==='wtfp_action'?$id:0);
    $p->update_meta_data('_wtf_promotion_featured',isset($_POST['_wtf_promotion_featured'])?'yes':'no');
});
add_filter('manage_wtfp_action_posts_columns',function($columns){$columns['wtfp_state']='Stan';$columns['wtfp_dates']='Termin (czas polski)';return $columns;});
add_action('manage_wtfp_action_posts_custom_column',function($column,$id){
    [$start,$end]=wtfp_dates($id);
    if($column==='wtfp_state')echo esc_html(wtfp_active($id)?'Aktywna':($end&&time()>=$end?'Zakończona':'Nieaktywna / zaplanowana'));
    if($column==='wtfp_dates'&&$start&&$end)echo esc_html(wp_date('d.m.Y H:i',$start,wtfp_timezone()).' — '.wp_date('d.m.Y H:i',$end,wtfp_timezone()).' (koniec wyłączny)');
},10,2);
add_filter('woocommerce_get_price_html',function($html,$product){
    if(is_admin()||!wtfp_product_active($product))return $html;
    $action=(int)$product->get_meta('_wtf_promotion_id');
    if($action!==(int)get_option('wtfp_blackfrog_action'))return $html;
    return '<span class="wtfp-price-label"><span class="wtfp-label" aria-label="Akcja BlackFrog"><span>BLACK<br>FROG</span></span>'.$html.'</span>';
},30,2);
add_filter('woocommerce_sale_flash',function($html,$post,$product){
    if(!$product instanceof WC_Product || !wtfp_product_active($product,(int)get_option('wtfp_blackfrog_action')))return $html;
    return str_replace('wtf-sale-badge"','wtf-sale-badge wtfp-sale-blackfrog"',$html);
},30,3);
add_action('wp_enqueue_scripts',function(){
    wp_enqueue_style('wtfp-promotions',plugins_url('promotions.css',__FILE__),[],filemtime(__DIR__.'/promotions.css'));
    wp_add_inline_style('wtfp-promotions',':root{--wtfp-foot:url("'.esc_url(get_theme_file_uri('assets/wtf-frog-foot.svg')).'")}');
});
add_filter('wtfb_banner_visible',function($visible,$banner){
    $owner=(int)get_post_meta($banner,'_wtfb_promotion_id',true);
    if($owner)return $visible && wtfp_active($owner);
    $actions=get_posts(['post_type'=>'wtfp_action','post_status'=>['publish','draft','private','trash'],'numberposts'=>-1,'meta_key'=>'_wtfp_banner','meta_value'=>$banner]);
    if(!$actions)return $visible;
    foreach($actions as $action)if(wtfp_active($action->ID))return $visible;
    return false;
},10,2);
