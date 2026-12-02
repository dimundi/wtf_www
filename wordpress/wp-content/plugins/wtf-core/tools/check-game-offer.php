<?php
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local')exit;
$ids=[];$terms=[];$originalPost=$_POST;$user=get_current_user_id();
$assert=function($condition,$message){if(!$condition)throw new RuntimeException($message);};
try{
 $suffix=wp_generate_password(8,false,false);$game='offer-check-'.strtolower($suffix);$other=$game.'-other';
 foreach([$game,$other] as $slug){$term=wp_insert_term($slug,'wtf_product_game',['slug'=>$slug]);if(is_wp_error($term))throw new RuntimeException($term->get_error_message());$terms[]=$term['term_id'];}
 $create=function($name,$slug)use(&$ids){$p=new WC_Product_Simple();$p->set_name($name);$p->set_status('publish');$p->set_regular_price('100');$p->set_stock_status('instock');$id=$p->save();$ids[]=$id;wp_set_object_terms($id,$slug,'wtf_product_game');return $p;};
 $a=$create('Pierwsza oferta',$game);$b=$create('Druga oferta',$game);$c=$create('Inna gra',$other);
 $assert(wtf_game_offer_product($game)===null,'Nieoznaczony produkt nie może się pojawić.');
 $admins=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);wp_set_current_user($admins[0]??0);
 $_POST=['_wtf_game_featured'=>'yes','wtf_game_offer_nonce'=>'invalid'];wtf_game_offer_save($a->get_id());
 $assert(get_post_meta($a->get_id(),'_wtf_game_featured',true)!=='yes','Błędny nonce musi blokować zapis.');
 $_POST=['_wtf_game_featured'=>'yes','wtf_game_offer_nonce'=>wp_create_nonce('wtf_game_offer')];wtf_game_offer_save($a->get_id());
 $assert(wtf_game_offer_product($game)?->get_id()===$a->get_id(),'Checkbox musi włączać ofertę.');
 update_post_meta($b->get_id(),'_wtf_game_featured','yes');update_post_meta($b->get_id(),'_wtf_game_featured_since',time()+1);
 $assert(wtf_game_offer_product($game)?->get_id()===$b->get_id(),'Ostatnio wyróżniona oferta powinna mieć pierwszeństwo.');
 update_post_meta($c->get_id(),'_wtf_game_featured','yes');update_post_meta($c->get_id(),'_wtf_game_featured_since',time()+2);
 $assert(wtf_game_offer_product($game)?->get_id()===$b->get_id(),'Inna gra nie może zastąpić oferty.');
 $b->set_stock_status('outofstock');$b->save();$assert(wtf_game_offer_product($game)?->get_id()===$a->get_id(),'Brak magazynowy wyklucza ofertę.');
 $a->set_catalog_visibility('hidden');$a->save();$assert(wtf_game_offer_product($game)===null,'Ukryty produkt nie może się pojawić.');
 $a->set_catalog_visibility('visible');$a->set_regular_price('123');$a->set_short_description('Aktualny opis oferty.');$a->save();
 $html=do_shortcode('[wtf_game_offer game="'.$game.'"]');$assert(str_contains($html,'Aktualny opis oferty.')&&str_contains($html,'123'),'Opis i cena muszą aktualizować się z produktu.');
 $assert(!str_contains($html,'AKTUALNA PROMOCJA'),'Cena regularna nie jest promocją.');
 $a->set_sale_price('99');$a->save();$assert(str_contains(do_shortcode('[wtf_game_offer game="'.$game.'"]'),'AKTUALNA PROMOCJA'),'Cena promocyjna powinna zmieniać etykietę.');
 $_POST=['wtf_game_offer_nonce'=>wp_create_nonce('wtf_game_offer')];wtf_game_offer_save($a->get_id());
 $assert(do_shortcode('[wtf_game_offer game="'.$game.'"]')==='','Odznaczenie checkboxa musi ukryć blok.');
 WP_CLI::log('PASS: nonce, checkbox, przypisanie gry, wybór oferty, magazyn, widoczność, aktualizacja ceny/opisu, etykieta promocji, wyłączenie.');
}finally{
 $_POST=$originalPost;wp_set_current_user($user);
 foreach($ids as $id)wp_delete_post($id,true);
 foreach($terms as $id)wp_delete_term($id,'wtf_product_game');
}
