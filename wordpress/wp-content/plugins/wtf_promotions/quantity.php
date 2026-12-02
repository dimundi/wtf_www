<?php
if(!defined('ABSPATH'))exit;

function wtfp_quantity_install(){
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $charset=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$wpdb->prefix}wtfp_pools (
        action_id bigint(20) unsigned NOT NULL,
        product_id bigint(20) unsigned NOT NULL,
        quantity_limit bigint(20) unsigned NOT NULL,
        used bigint(20) unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (action_id,product_id)
    ) ENGINE=InnoDB $charset;");
    dbDelta("CREATE TABLE {$wpdb->prefix}wtfp_claims (
        order_id bigint(20) unsigned NOT NULL,
        action_id bigint(20) unsigned NOT NULL,
        product_id bigint(20) unsigned NOT NULL,
        quantity bigint(20) unsigned NOT NULL,
        released tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY  (order_id,action_id,product_id)
    ) ENGINE=InnoDB $charset;");
    update_option('wtfp_quantity_schema','1',false);
}
add_action('init',function(){if(get_option('wtfp_quantity_schema')!=='1')wtfp_quantity_install();},5);

function wtfp_pool($action,$product){
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare("SELECT quantity_limit,used FROM {$wpdb->prefix}wtfp_pools WHERE action_id=%d AND product_id=%d",$action,$product),ARRAY_A);
}
function wtfp_remaining($action,$product){
    $limits=(array)get_post_meta($action,'_wtfp_limits',true);
    if(!isset($limits[$product]))return null;
    $pool=wtfp_pool($action,$product);
    return max(0,(int)$limits[$product]-(int)($pool['used']??0));
}
function wtfp_save_limits($action,$limits){
    global $wpdb;
    foreach($limits as $pid=>$limit){
        $wpdb->query($wpdb->prepare("INSERT INTO {$wpdb->prefix}wtfp_pools (action_id,product_id,quantity_limit,used) VALUES (%d,%d,%d,0) ON DUPLICATE KEY UPDATE quantity_limit=VALUES(quantity_limit)",$action,$pid,$limit));
    }
    update_post_meta($action,'_wtfp_limits',$limits);
}

// Persist which campaign actually priced this item, independent of later edits.
add_action('woocommerce_checkout_create_order_line_item',function($item,$key,$values,$order){
    $p=$values['data'];$snapshot=$p->get_meta('_wtfp_snapshot');$action=(int)$p->get_meta('_wtf_promotion_id');
    if(!is_array($snapshot)||!wtfp_active($action)||$p->get_sale_price('edit')!==($snapshot['applied']??null))return;
    if(wtfp_remaining($action,$p->get_id())===null)return;
    $item->add_meta_data('_wtfp_action_id',$action,true);
},10,4);

/** One transaction across all products; conditional increments prevent overselling. */
function wtfp_reserve_order($order){
    global $wpdb;
    if(is_numeric($order))$order=wc_get_order($order);
    if(!$order)return;
    $needs=[];
    foreach($order->get_items() as $item){
        $action=(int)$item->get_meta('_wtfp_action_id');
        // Also covers Store API checkout, which does not run the classic line-item hook.
        if(!$action){
            $p=$item->get_product();if(!$p)continue;
            $candidate=(int)$p->get_meta('_wtf_promotion_id');
            if(!$candidate || wtfp_remaining($candidate,$p->get_id())===null)continue;
            $prices=(array)get_post_meta($candidate,'_wtfp_prices',true);
            $percent=(float)get_post_meta($candidate,'_wtfp_percent',true);
            $target=$prices[$p->get_id()]??($percent>0?(float)$p->get_regular_price('edit')*(1-$percent/100):null);
            if($target===null || (float)$target<=0 || (float)$target>=(float)$p->get_regular_price('edit'))continue;
            $expected=wc_get_price_excluding_tax($p,['price'=>$target,'qty'=>$item->get_quantity()]);
            if(abs((float)$item->get_subtotal()-(float)$expected)>0.02)continue;
            $action=$candidate;$item->update_meta_data('_wtfp_action_id',$action);$item->save();
        }
        $pid=$item->get_product_id();$key=$action.':'.$pid;
        if(!isset($needs[$key]))$needs[$key]=['action'=>$action,'product'=>$pid,'quantity'=>0];
        $needs[$key]['quantity']+=(int)$item->get_quantity();
    }
    if(!$needs)return;
    ksort($needs);
    $wpdb->query('START TRANSACTION');
    try{
        foreach($needs as $need){
            ['action'=>$action,'product'=>$pid,'quantity'=>$quantity]=$need;
            // Lock in the same order for concurrent multi-product checkouts.
            $pool=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}wtfp_pools WHERE action_id=%d AND product_id=%d FOR UPDATE",$action,$pid),ARRAY_A);
            if(!$pool)throw new RuntimeException('Nie można zarezerwować puli promocyjnej. Odśwież koszyk.');
            $claim=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}wtfp_claims WHERE order_id=%d AND action_id=%d AND product_id=%d",$order->get_id(),$action,$pid),ARRAY_A);
            if($claim && !$claim['released'])continue;
            if(!wtfp_active($action))throw new RuntimeException('Promocja zakończyła się. Odśwież koszyk.');
            $updated=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}wtfp_pools SET used=used+%d WHERE action_id=%d AND product_id=%d AND used+%d<=quantity_limit",$quantity,$action,$pid,$quantity));
            if($updated!==1)throw new RuntimeException('Pula promocyjna produktu „'.get_the_title($pid).'” jest niewystarczająca. Zmniejsz ilość lub odśwież koszyk.');
            $saved=$wpdb->query($wpdb->prepare("INSERT INTO {$wpdb->prefix}wtfp_claims (order_id,action_id,product_id,quantity,released) VALUES (%d,%d,%d,%d,0) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),released=0",$order->get_id(),$action,$pid,$quantity));
            if($saved===false)throw new RuntimeException('Nie udało się zapisać rezerwacji promocji. Spróbuj ponownie.');
        }
        $wpdb->query('COMMIT');
    }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    wtfp_sync();
}
add_action('woocommerce_checkout_order_created','wtfp_reserve_order',20);
add_action('woocommerce_store_api_checkout_order_processed','wtfp_reserve_order',20);
add_action('woocommerce_before_pay_action','wtfp_reserve_order',5);
add_action('woocommerce_order_status_changed',function($id,$from,$to,$order){
    if(!in_array($to,['processing','completed','on-hold'],true))return;
    try{wtfp_reserve_order($order);}catch(Throwable $e){
        $order->add_order_note('WTF Promocje: '.$e->getMessage().' Wymagana ręczna weryfikacja ceny i płatności.');
        if($to!=='on-hold')$order->update_status('on-hold');
    }
},10,4);

function wtfp_release_order($order_id){
    global $wpdb;
    $claims=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}wtfp_claims WHERE order_id=%d AND released=0 ORDER BY action_id,product_id",$order_id),ARRAY_A);
    $wpdb->query('START TRANSACTION');
    try{
        foreach($claims as $claim){
            $wpdb->get_var($wpdb->prepare("SELECT used FROM {$wpdb->prefix}wtfp_pools WHERE action_id=%d AND product_id=%d FOR UPDATE",$claim['action_id'],$claim['product_id']));
            $changed=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}wtfp_claims SET released=1 WHERE order_id=%d AND action_id=%d AND product_id=%d AND released=0",$order_id,$claim['action_id'],$claim['product_id']));
            if($changed===1)$wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}wtfp_pools SET used=GREATEST(0,used-%d) WHERE action_id=%d AND product_id=%d",$claim['quantity'],$claim['action_id'],$claim['product_id']));
        }
        $wpdb->query('COMMIT');
    }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    wtfp_sync();
}
foreach(['cancelled','failed','refunded'] as $status)add_action('woocommerce_order_status_'.$status,'wtfp_release_order');

add_action('woocommerce_check_cart_items',function(){
    if(!WC()->cart)return;
    $quantities=[];$products=[];
    foreach(WC()->cart->get_cart() as $line){
        $p=$line['data'];$action=(int)$p->get_meta('_wtf_promotion_id');
        if(!$p->get_meta('_wtfp_snapshot')||!wtfp_active($action))continue;
        $key=$action.':'.$p->get_id();$quantities[$key]=($quantities[$key]??0)+(int)$line['quantity'];$products[$key]=$p;
    }
    foreach($quantities as $key=>$quantity){
        $p=$products[$key];$left=wtfp_remaining((int)$p->get_meta('_wtf_promotion_id'),$p->get_id());
        if($left!==null&&$quantity>$left)wc_add_notice('W promocji dla produktu „'.$p->get_name().'” pozostało '.$left.' szt. Zmniejsz ilość lub odśwież koszyk.','error');
    }
});
// Refresh stale cart product objects after a reservation exhausts the campaign.
add_action('woocommerce_before_calculate_totals',function($cart){
    foreach($cart->get_cart() as $key=>$line){
        $old=$line['data'];
        if(!$old->get_meta('_wtf_promotion_id')&&!$old->get_meta('_wtfp_snapshot'))continue;
        $fresh=wc_get_product($old->get_id());if(!$fresh)continue;
        $old->set_price($fresh->get_price('edit'));
        $old->set_sale_price($fresh->get_sale_price('edit'));
        $old->update_meta_data('_wtfp_snapshot',$fresh->get_meta('_wtfp_snapshot'));
    }
},5);
