<?php
/**
 * Plugin Name: WTF Edytor Ról
 * Description: Prosty panel dodatkowych uprawnień użytkowników WTF, oparty na capabilities WordPressa.
 * Version: 0.1.0
 */
if (!defined('ABSPATH')) exit;
function wtfre_capabilities() {
    return ['klanarchia_editor_creator' => ['label' => 'Projektowanie materiałów Klanarchii', 'description' => 'Dostęp do części projektowej: talentów, szablonów, stylów, kolorów i eksportu.']];
}
function wtfre_allowed() { return current_user_can('manage_options') && current_user_can('edit_users'); }
add_action('admin_menu', function () {
    if (wtfre_allowed()) add_users_page('WTF Edytor Ról', 'WTF Edytor Ról', 'manage_options', 'wtf-role-editor', 'wtfre_page');
});
function wtfre_inherited($user, $cap) {
    foreach ($user->roles as $role) { $object = get_role($role); if ($object && !empty($object->capabilities[$cap])) return true; }
    return false;
}
add_action('admin_post_wtfre_save', function () {
    if (!wtfre_allowed()) wp_die('Brak uprawnień.', '', ['response'=>403]);
    $id = absint($_POST['user_id'] ?? 0);
    check_admin_referer('wtfre_save_'.$id);
    $user = get_user_by('id', $id);
    if (!$user || !current_user_can('edit_user', $id)) wp_die('Nie można edytować tego użytkownika.', '', ['response'=>403]);
    if (!user_can($user, 'manage_options')) {
        $selected = isset($_POST['capabilities']) && is_array($_POST['capabilities']) ? wp_unslash($_POST['capabilities']) : [];
        foreach (wtfre_capabilities() as $cap => $definition) {
            if (wtfre_inherited($user, $cap)) continue;
            if (in_array($cap, $selected, true)) $user->add_cap($cap); else $user->remove_cap($cap);
        }
    }
    wp_safe_redirect(add_query_arg(['page'=>'wtf-role-editor','user_id'=>$id,'saved'=>1], admin_url('users.php'))); exit;
});
add_filter('user_row_actions', function ($actions, $user) {
    if (wtfre_allowed() && current_user_can('edit_user', $user->ID)) $actions['wtfre'] = '<a href="'.esc_url(add_query_arg(['page'=>'wtf-role-editor','user_id'=>$user->ID],admin_url('users.php'))).'">Uprawnienia WTF</a>';
    return $actions;
}, 10, 2);
function wtfre_page() {
    if (!wtfre_allowed()) wp_die('Brak uprawnień.', '', ['response'=>403]);
    $id = absint($_GET['user_id'] ?? 0); $user = $id ? get_user_by('id',$id) : false;
    echo '<div class="wrap"><h1>WTF Edytor Ról</h1><p>Dodatkowe uprawnienia użytkownika. Jego dotychczasowa rola pozostaje bez zmian.</p>';
    if ($user && current_user_can('edit_user',$id)) {
        echo '<p><a href="'.esc_url(admin_url('users.php?page=wtf-role-editor')).'">Wybierz innego użytkownika</a></p><h2>'.esc_html($user->display_name).' <small>('.esc_html($user->user_login).')</small></h2>';
        if (isset($_GET['saved'])) echo '<div class="notice notice-success"><p>Zapisano uprawnienia.</p></div>';
        $admin = user_can($user,'manage_options');
        if ($admin) echo '<p>Administrator ma zawsze pełny dostęp do edytora Klanarchii.</p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="wtfre_save"><input type="hidden" name="user_id" value="'.esc_attr($id).'">';
        wp_nonce_field('wtfre_save_'.$id);
        foreach (wtfre_capabilities() as $cap=>$definition) {
            $inherited = wtfre_inherited($user,$cap);
            echo '<p><label><input type="checkbox" name="capabilities[]" value="'.esc_attr($cap).'" '.checked($admin || user_can($user,$cap),true,false).' '.disabled($admin || $inherited,true,false).'> <strong>'.esc_html($definition['label']).'</strong></label><br><span class="description">'.esc_html($definition['description']).'</span><br><code>'.esc_html($cap).'</code>'.($inherited?'<br><span class="description">Uprawnienie nadane przez rolę; nie można odebrać go indywidualnym przełącznikiem.</span>':'').'</p>';
        }
        if (!$admin) submit_button('Zapisz uprawnienia');
        echo '</form>';
    } else {
        $adding = isset($_GET['add']);
        echo $adding ? '<p><a href="'.esc_url(admin_url('users.php?page=wtf-role-editor')).'">Wróć do uprawnionych użytkowników</a></p><h2>Dodaj użytkownika</h2>' : '<p><a class="button button-primary" href="'.esc_url(admin_url('users.php?page=wtf-role-editor&add=1')).'">Dodaj użytkownika</a></p>';
        $search = sanitize_text_field(wp_unslash($_GET['s'] ?? '')); $page = max(1,absint($_GET['paged'] ?? 1));
        $args=['number'=>25,'offset'=>($page-1)*25,'orderby'=>'login','order'=>'ASC'];
        if (!$adding) $args['capability'] = array_keys(wtfre_capabilities());
        else $args['capability__not_in'] = array_keys(wtfre_capabilities());
        if ($search!=='') { $args['search']='*'.$search.'*'; $args['search_columns']=['user_login','user_email','display_name']; }
        $query = new WP_User_Query($args);
        echo '<form method="get"><input type="hidden" name="page" value="wtf-role-editor">'.($adding?'<input type="hidden" name="add" value="1">':'').'<label for="wtfre-search">Użytkownik </label><input id="wtfre-search" type="search" name="s" value="'.esc_attr($search).'" placeholder="Login, nazwa lub e-mail"> '; submit_button('Szukaj','secondary','',false); echo '</form><br><table class="widefat striped"><thead><tr><th>Użytkownik</th><th>Login</th><th>Uprawnienia WTF</th></tr></thead><tbody>';
        foreach ($query->get_results() as $person) {
            if (!current_user_can('edit_user',$person->ID)) continue;
            $names=[]; foreach(wtfre_capabilities() as $cap=>$definition) if(user_can($person,'manage_options') || user_can($person,$cap)) $names[]=$definition['label'];
            echo '<tr><td><a href="'.esc_url(add_query_arg(['page'=>'wtf-role-editor','user_id'=>$person->ID],admin_url('users.php'))).'">'.esc_html($person->display_name).'</a></td><td>'.esc_html($person->user_login).'</td><td>'.esc_html(implode(', ',$names) ?: 'Brak').'</td></tr>';
        }
        if (!$query->get_results()) echo '<tr><td colspan="3">'.($adding?'Brak pasujących użytkowników.':'Nie nadano jeszcze tego uprawnienia żadnemu użytkownikowi.').'</td></tr>';
        echo '</tbody></table><p>'.wp_kses_post(paginate_links(['base'=>add_query_arg(['page'=>'wtf-role-editor','s'=>$search,'add'=>$adding?1:false,'paged'=>'%#%'],admin_url('users.php')),'format'=>'','current'=>$page,'total'=>max(1,ceil($query->get_total()/25))])).'</p>';
    }
    echo '</div>';
}
