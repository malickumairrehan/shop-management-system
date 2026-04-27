<?php
require_once('auth.php');
ensure_authenticated($conn);
if(isset($_GET['lang']) && setting_enabled($conn, 'allow_urdu_ui_toggle')){
    set_ui_language($_GET['lang']);
    $redirect = strtok($_SERVER['REQUEST_URI'], '?');
    $query = $_GET;
    unset($query['lang']);
    $query_string = http_build_query($query);
    header('Location:' . $redirect . ($query_string ? '?' . $query_string : ''));
    exit;
}
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
ensure_page_access($page);
$shop_name = get_system_setting($conn, 'shop_name', 'Shop Management System');
$allow_urdu_toggle = setting_enabled($conn, 'allow_urdu_ui_toggle');
$urdu_ui_enabled = is_urdu_interface_enabled($conn);
$language_toggle_query = $_GET;
$language_toggle_query['lang'] = current_ui_language() === 'ur' ? 'en' : 'ur';
$language_toggle_href = './?' . http_build_query($language_toggle_query);
$page_title = ucwords(str_replace('_', ' ', $page));
$page_titles = array(
    'home' => 'Dashboard',
    'sales' => 'Sales POS',
    'sales_report' => 'Sales Report',
    'users' => 'User Management'
);
$page_title = isset($page_titles[$page]) ? $page_titles[$page] : $page_title;

$nav_sections = array(
    array(
        'label' => 'Core',
        'items' => array(
            array('page' => 'home', 'label' => 'Dashboard', 'icon' => 'fa-solid fa-chart-pie', 'show' => has_permission('dashboard.view')),
            array('page' => 'sales', 'label' => 'POS', 'icon' => 'fa-solid fa-cash-register', 'show' => has_permission('sales.view')),
            array('page' => 'sales_report', 'label' => 'Sales Report', 'icon' => 'fa-solid fa-receipt', 'show' => can_view_report_scope('own'))
        )
    ),
    array(
        'label' => 'Catalog',
        'items' => array(
            array('page' => 'products', 'label' => 'Products', 'icon' => 'fa-solid fa-box-open', 'show' => has_permission('products.view')),
            array('page' => 'stocks', 'label' => 'Stock', 'icon' => 'fa-solid fa-warehouse', 'show' => has_permission('stocks.view')),
            array('page' => 'customers', 'label' => 'Customers', 'icon' => 'fa-solid fa-user-group', 'show' => has_permission('customers.view')),
            array('page' => 'suppliers', 'label' => 'Suppliers', 'icon' => 'fa-solid fa-truck-field', 'show' => has_permission('suppliers.view'))
        )
    ),
    array(
        'label' => 'Operations',
        'items' => array(
            array('page' => 'staff', 'label' => 'Staff', 'icon' => 'fa-solid fa-id-badge', 'show' => has_permission('staff.view')),
            array('page' => 'stores', 'label' => 'Stores', 'icon' => 'fa-solid fa-store', 'show' => has_permission('stores.view')),
            array('page' => 'reports', 'label' => 'Reports', 'icon' => 'fa-solid fa-chart-line', 'show' => has_permission('reports.analytics'))
        )
    ),
    array(
        'label' => 'Administration',
        'items' => array(
            array('page' => 'users', 'label' => 'Users', 'icon' => 'fa-solid fa-users-gear', 'show' => has_permission('users.manage')),
            array('page' => 'maintenance', 'label' => 'Maintenance', 'icon' => 'fa-solid fa-screwdriver-wrench', 'show' => has_permission('maintenance.manage')),
            array('page' => 'settings', 'label' => 'Settings', 'icon' => 'fa-solid fa-sliders', 'show' => has_permission('settings.manage'))
        )
    )
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title) ?> | <?php echo htmlspecialchars($shop_name) ?></title>
    <link rel="stylesheet" href="./Font-Awesome-master/css/all.min.css">
    <link rel="stylesheet" href="./css/bootstrap.min.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <link rel="stylesheet" href="./assets/css/responsive.css">
    <link rel="stylesheet" href="./css/app.css">
    <link rel="stylesheet" href="./select2/css/select2.min.css">
    <link rel="stylesheet" href="./DataTables/datatables.min.css">
    <script src="./js/jquery-3.6.0.min.js"></script>
    <script src="./js/popper.min.js"></script>
    <script src="./js/bootstrap.min.js"></script>
    <script src="./DataTables/datatables.min.js"></script>
    <script src="./select2/js/select2.full.min.js"></script>
    <script src="./Font-Awesome-master/js/all.min.js"></script>
    <script src="./js/script.js"></script>
    <script src="./js/receipt-print.js"></script>
</head>
<body class="<?php echo $urdu_ui_enabled ? 'urdu-ui' : '' ?>">
    <div class="app-shell">
        <div class="app-sidebar-overlay" data-sidebar-close></div>
        <aside class="app-sidebar" id="appSidebar">
            <div class="app-brand">
                <div class="app-brand-mark"><i class="fa-solid fa-bag-shopping"></i></div>
                <div class="app-brand-text">
                    <p class="app-brand-title"><?php echo htmlspecialchars($shop_name, ENT_QUOTES) ?></p>
                    <p class="app-brand-subtitle">Responsive shop operations panel</p>
                </div>
            </div>
            <?php foreach($nav_sections as $section): ?>
                <?php
                $visible_items = array_filter($section['items'], function($item){
                    return $item['show'];
                });
                if(empty($visible_items)){
                    continue;
                }
                ?>
                <div class="app-sidebar-nav">
                    <div class="app-nav-label"><?php echo htmlspecialchars($section['label']) ?></div>
                    <?php foreach($visible_items as $item): ?>
                    <a class="app-nav-link <?php echo $page === $item['page'] ? 'active' : '' ?>" href="./?page=<?php echo urlencode($item['page']) ?>">
                        <i class="<?php echo htmlspecialchars($item['icon']) ?>"></i>
                        <span><?php echo htmlspecialchars($item['label']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <div class="app-sidebar-footer">
                <div class="fw-semibold">Signed in as</div>
                <div><?php echo htmlspecialchars($_SESSION['fullname']) ?></div>
                <div class="text-white-50"><?php echo htmlspecialchars($_SESSION['role_name']) ?></div>
            </div>
        </aside>

        <main class="app-main">
            <header class="app-topbar">
                <div class="app-topbar-inner">
                    <div class="app-topbar-start">
                        <button class="app-menu-toggle" type="button" id="appMenuToggle" aria-label="Toggle navigation">
                            <i class="fa-solid fa-bars"></i>
                        </button>
                        <div class="app-page-intro">
                            <h1 class="app-page-title"><?php echo htmlspecialchars($page_title) ?></h1>
                            <p class="app-page-subtitle">Manage shop workflows with a faster, mobile-ready interface.</p>
                        </div>
                    </div>
                    <div class="app-topbar-end">
                        <div class="app-profile-chip">
                            <div class="app-profile-avatar">
                                <?php echo htmlspecialchars(strtoupper(substr($_SESSION['fullname'], 0, 1))) ?>
                            </div>
                            <div class="app-profile-meta">
                                <div class="app-profile-name"><?php echo htmlspecialchars($_SESSION['fullname']) ?></div>
                                <div class="app-profile-role"><?php echo htmlspecialchars($_SESSION['role_name']) ?></div>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm dropdown-toggle" type="button" id="topbarProfileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                    Menu
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="topbarProfileDropdown">
                                    <li><a class="dropdown-item" href="./?page=manage_account">Manage Account</a></li>
                                    <?php if($allow_urdu_toggle && setting_enabled($conn, 'enable_urdu_font')): ?>
                                    <li><a class="dropdown-item" href="<?php echo htmlspecialchars($language_toggle_href, ENT_QUOTES) ?>"><?php echo current_ui_language() === 'ur' ? 'Switch to English UI' : 'Switch to Urdu UI' ?></a></li>
                                    <?php endif; ?>
                                    <li><a class="dropdown-item text-danger" href="./Actions.php?a=logout">Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <section class="app-content-wrap">
                <div class="app-content-inner" id="page-container">
                    <?php if(isset($_SESSION['flashdata'])): ?>
                    <div class="dynamic_alert alert alert-<?php echo $_SESSION['flashdata']['type'] ?> shadow">
                        <div class="d-flex justify-content-between gap-3 align-items-start">
                            <div><?php echo $_SESSION['flashdata']['msg'] ?></div>
                            <a href="javascript:void(0)" class="text-dark text-decoration-none fw-bold" onclick="$(this).closest('.dynamic_alert').hide('slow').remove()">×</a>
                        </div>
                    </div>
                    <?php unset($_SESSION['flashdata']) ?>
                    <?php endif; ?>
                    <?php
                    $view_path = __DIR__ . '/views/pages/' . $page . '.php';
                    $legacy_path = __DIR__ . '/' . $page . '.php';
                    include is_file($view_path) ? $view_path : $legacy_path;
                    ?>
                </div>
            </section>
        </main>
    </div>

    <div class="modal fade" id="uni_modal" role="dialog" data-bs-backdrop="static" data-bs-keyboard="true">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title"></h5>
                </div>
                <div class="modal-body"></div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-primary btn-sm" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="uni_modal_secondary" role="dialog" data-bs-backdrop="static" data-bs-keyboard="true">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title"></h5>
                </div>
                <div class="modal-body"></div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-primary btn-sm" id="submit" onclick="$('#uni_modal_secondary form').submit()">Save</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="confirm_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title">Confirmation</h5>
                </div>
                <div class="modal-body">
                    <div id="delete_content"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-primary btn-sm" id="confirm" onclick="">Continue</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
