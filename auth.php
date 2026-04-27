<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

require_once(__DIR__ . '/DBConnection.php');

function default_role_permissions(){
    return array(
        'admin' => array('*'),
        'manager' => array(
            'dashboard.view',
            'products.view',
            'products.manage',
            'stocks.view',
            'stocks.manage',
            'customers.view',
            'customers.manage',
            'stores.view',
            'stores.manage',
            'suppliers.view',
            'suppliers.manage',
            'staff.view',
            'staff.manage',
            'sales.view',
            'sales.manage',
            'reports.view',
            'reports.analytics',
            'settings.manage'
        ),
        'user' => array(
            'dashboard.view',
            'sales.view',
            'sales.manage',
            'reports.view_own',
            'customers.view',
            'stores.view',
            'suppliers.view'
        )
    );
}

function get_role_type_value($slug){
    return $slug === 'admin' ? 1 : 0;
}

function get_system_settings($conn){
    if(isset($GLOBALS['bsms_settings_cache']) && is_array($GLOBALS['bsms_settings_cache'])){
        return $GLOBALS['bsms_settings_cache'];
    }

    $settings_cache = array();
    $result = $conn->query("SELECT `meta_key`, `meta_value` FROM `system_settings`");
    while($result && $row = $result->fetch_assoc()){
        $settings_cache[$row['meta_key']] = $row['meta_value'];
    }

    $GLOBALS['bsms_settings_cache'] = $settings_cache;
    return $GLOBALS['bsms_settings_cache'];
}

function get_system_setting($conn, $key, $default = null){
    $settings = get_system_settings($conn);
    return isset($settings[$key]) ? $settings[$key] : $default;
}

function refresh_system_settings_cache($conn){
    unset($GLOBALS['bsms_settings_cache']);
    return get_system_settings($conn);
}

function setting_enabled($conn, $key, $default = false){
    $value = get_system_setting($conn, $key, $default ? '1' : '0');
    return in_array((string) $value, array('1', 'true', 'yes', 'on'), true);
}

function set_ui_language($lang){
    $_SESSION['ui_lang'] = in_array($lang, array('en', 'ur'), true) ? $lang : 'en';
}

function current_ui_language(){
    return isset($_SESSION['ui_lang']) ? $_SESSION['ui_lang'] : 'en';
}

function is_urdu_interface_enabled($conn){
    return setting_enabled($conn, 'enable_urdu_font') && setting_enabled($conn, 'allow_urdu_ui_toggle') && current_ui_language() === 'ur';
}

function product_display_name($row, $prefer_urdu = false){
    $urdu = isset($row['name_urdu']) ? trim((string) $row['name_urdu']) : '';
    $english = isset($row['name']) ? trim((string) $row['name']) : '';
    if($prefer_urdu && $urdu !== ''){
        return $urdu;
    }
    return $english;
}

function product_secondary_name($row, $prefer_urdu = false){
    $urdu = isset($row['name_urdu']) ? trim((string) $row['name_urdu']) : '';
    $english = isset($row['name']) ? trim((string) $row['name']) : '';
    if($prefer_urdu){
        return $english;
    }
    return $urdu;
}

function map_permissions($role){
    $default_permissions = default_role_permissions();
    $permissions = array();
    $slug = isset($role['role_slug']) && $role['role_slug'] ? $role['role_slug'] : 'user';

    if(isset($role['permissions']) && $role['permissions'] !== null && $role['permissions'] !== ''){
        $decoded = json_decode($role['permissions'], true);
        if(is_array($decoded)){
            $permissions = $decoded;
        }
    }

    if(empty($permissions) && isset($default_permissions[$slug])){
        $permissions = $default_permissions[$slug];
    }

    return $permissions;
}

function hydrate_user_session($user){
    $role_slug = isset($user['role_slug']) && $user['role_slug'] ? $user['role_slug'] : ((isset($user['type']) && (int) $user['type'] === 1) ? 'admin' : 'user');
    $role_name = isset($user['role_name']) && $user['role_name'] ? $user['role_name'] : (($role_slug === 'admin') ? 'Admin' : 'Staff/User');
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['status'] = (int) $user['status'];
    $_SESSION['type'] = isset($user['type']) ? (int) $user['type'] : get_role_type_value($role_slug);
    $_SESSION['role_id'] = isset($user['role_id']) ? (int) $user['role_id'] : null;
    $_SESSION['role_name'] = $role_name;
    $_SESSION['role_slug'] = $role_slug;
    $_SESSION['permissions'] = map_permissions($user);
}

function current_permissions(){
    return isset($_SESSION['permissions']) && is_array($_SESSION['permissions']) ? $_SESSION['permissions'] : array();
}

function has_permission($permission){
    $permissions = current_permissions();
    if(in_array('*', $permissions, true)){
        return true;
    }
    return in_array($permission, $permissions, true);
}

function can_view_report_scope($scope = 'all'){
    if($scope === 'all'){
        return has_permission('reports.view');
    }
    return has_permission('reports.view') || has_permission('reports.view_own');
}

function page_permission_map(){
    return array(
        'home' => 'dashboard.view',
        'products' => 'products.view',
        'stocks' => 'stocks.view',
        'sales' => 'sales.view',
        'sales_report' => 'reports.view_own',
        'customers' => 'customers.view',
        'staff' => 'staff.view',
        'stores' => 'stores.view',
        'suppliers' => 'suppliers.view',
        'reports' => 'reports.analytics',
        'users' => 'users.manage',
        'maintenance' => 'maintenance.manage',
        'settings' => 'settings.manage',
        'manage_account' => 'dashboard.view'
    );
}

function resolve_page_permission($page){
    $map = page_permission_map();
    return isset($map[$page]) ? $map[$page] : null;
}

function page_is_allowed($page){
    $permission = resolve_page_permission($page);
    if($permission === null){
        return false;
    }
    if($page === 'sales_report'){
        return can_view_report_scope('own');
    }
    return has_permission($permission);
}

function ensure_page_access($page){
    if(page_is_allowed($page)){
        return;
    }
    $_SESSION['flashdata'] = array(
        'type' => 'danger',
        'msg' => 'You are not authorized to access the requested page.'
    );
    header('Location:./');
    exit;
}

function action_permission_map(){
    return array(
        'save_user' => 'users.manage',
        'delete_user' => 'users.manage',
        'update_user_access' => 'users.manage',
        'save_settings' => 'settings.manage',
        'module_api' => 'dashboard.view',
        'save_category' => 'maintenance.manage',
        'delete_category' => 'maintenance.manage',
        'save_product' => 'products.manage',
        'delete_product' => 'products.manage',
        'save_stock' => 'stocks.manage',
        'delete_stock' => 'stocks.manage',
        'save_transaction' => 'sales.manage',
        'delete_transaction' => 'sales.manage'
    );
}

function action_is_allowed($action){
    $map = action_permission_map();
    if(!isset($map[$action])){
        return true;
    }
    return has_permission($map[$action]);
}

function require_action_access($action){
    if(action_is_allowed($action)){
        return;
    }
    http_response_code(403);
    echo json_encode(array(
        'status' => 'failed',
        'msg' => 'You are not authorized to perform this action.'
    ));
    exit;
}

function fetch_user_with_role($conn, $user_id){
    $stmt = $conn->prepare("SELECT u.user_id, u.fullname, u.username, u.status, u.type, u.role_id, r.name as role_name, r.slug as role_slug, r.permissions
        FROM `user_list` u
        LEFT JOIN `roles` r ON r.role_id = u.role_id
        WHERE u.user_id = ?
        LIMIT 1");
    if(!$stmt){
        return null;
    }
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $user ?: null;
}

function refresh_current_user_session($conn, $user_id = null){
    $user_id = $user_id ?: (isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0);
    if($user_id <= 0){
        return false;
    }
    $user = fetch_user_with_role($conn, $user_id);
    if(!$user || (int) $user['status'] !== 1){
        logout_and_redirect('./login.php');
    }
    hydrate_user_session($user);
    return true;
}

function ensure_authenticated($conn, $redirect = './login.php'){
    if(!isset($_SESSION['user_id']) || (int) $_SESSION['user_id'] <= 0){
        header('Location:' . $redirect);
        exit;
    }
    refresh_current_user_session($conn, (int) $_SESSION['user_id']);
}

function logout_and_redirect($redirect = './'){
    $_SESSION = array();
    if(ini_get('session.use_cookies')){
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location:' . $redirect);
    exit;
}
