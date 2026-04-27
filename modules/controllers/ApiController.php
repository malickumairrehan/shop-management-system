<?php
require_once(__DIR__ . '/../services/CustomerService.php');
require_once(__DIR__ . '/../services/StaffService.php');
require_once(__DIR__ . '/../services/StoreService.php');
require_once(__DIR__ . '/../services/SupplierService.php');
require_once(__DIR__ . '/../services/ReportService.php');

class ApiController {
    protected $db;

    public function __construct($db){
        $this->db = $db;
    }

    public function handle(){
        $module = isset($_GET['module']) ? $_GET['module'] : '';
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';

        switch($module){
            case 'customers':
                return $this->handleCustomers($action);
            case 'staff':
                return $this->handleStaff($action);
            case 'stores':
                return $this->handleStores($action);
            case 'suppliers':
                return $this->handleSuppliers($action);
            case 'reports':
                return $this->handleReports($action);
            default:
                http_response_code(404);
                return array('status' => 'failed', 'msg' => 'Module not found.');
        }
    }

    protected function handleCustomers($action){
        if(!has_permission($action === 'list' || $action === 'get' || $action === 'lookup' ? 'customers.view' : 'customers.manage')){
            http_response_code(403);
            return array('status' => 'failed', 'msg' => 'Unauthorized access to customer module.');
        }
        $service = new CustomerService($this->db);
        switch($action){
            case 'list':
                return array('status' => 'success', 'data' => $service->list($_GET['search'] ?? ''));
            case 'get':
                $record = $service->get((int) ($_GET['id'] ?? 0));
                return $record ? array('status' => 'success', 'data' => $record) : array('status' => 'failed', 'msg' => 'Customer not found.');
            case 'lookup':
                return array('status' => 'success', 'data' => $service->quickLookup());
            case 'save':
                return $service->save($_POST);
            case 'delete':
                return $service->delete((int) ($_POST['id'] ?? 0));
            default:
                http_response_code(404);
                return array('status' => 'failed', 'msg' => 'Customer action not found.');
        }
    }

    protected function handleStaff($action){
        if(!has_permission($action === 'list' || $action === 'list_shifts' || $action === 'list_attendance' ? 'staff.view' : 'staff.manage')){
            http_response_code(403);
            return array('status' => 'failed', 'msg' => 'Unauthorized access to staff module.');
        }
        $service = new StaffService($this->db);
        switch($action){
            case 'list':
                return array('status' => 'success', 'data' => $service->listStaff($_GET['search'] ?? ''));
            case 'save':
                return $service->saveStaff($_POST);
            case 'delete':
                return $service->deleteStaff((int) ($_POST['id'] ?? 0));
            case 'list_shifts':
                return array('status' => 'success', 'data' => $service->listShifts());
            case 'save_shift':
                return $service->saveShift($_POST);
            case 'delete_shift':
                return $service->deleteShift((int) ($_POST['id'] ?? 0));
            case 'list_attendance':
                return array('status' => 'success', 'data' => $service->listAttendance());
            case 'save_attendance':
                return $service->saveAttendance($_POST);
            case 'delete_attendance':
                return $service->deleteAttendance((int) ($_POST['id'] ?? 0));
            default:
                http_response_code(404);
                return array('status' => 'failed', 'msg' => 'Staff action not found.');
        }
    }

    protected function handleStores($action){
        if(!has_permission($action === 'list' || $action === 'inventory' || $action === 'transfers' ? 'stores.view' : 'stores.manage')){
            http_response_code(403);
            return array('status' => 'failed', 'msg' => 'Unauthorized access to store module.');
        }
        $service = new StoreService($this->db);
        switch($action){
            case 'list':
                return array('status' => 'success', 'data' => $service->listStores($_GET['search'] ?? ''));
            case 'save':
                return $service->saveStore($_POST);
            case 'delete':
                return $service->deleteStore((int) ($_POST['id'] ?? 0));
            case 'inventory':
                return array('status' => 'success', 'data' => $service->inventoryOverview());
            case 'transfers':
                return array('status' => 'success', 'data' => $service->listTransfers());
            case 'save_transfer':
                return $service->saveTransfer($_POST);
            default:
                http_response_code(404);
                return array('status' => 'failed', 'msg' => 'Store action not found.');
        }
    }

    protected function handleSuppliers($action){
        if(!has_permission($action === 'list' || $action === 'purchase_orders' ? 'suppliers.view' : 'suppliers.manage')){
            http_response_code(403);
            return array('status' => 'failed', 'msg' => 'Unauthorized access to supplier module.');
        }
        $service = new SupplierService($this->db);
        switch($action){
            case 'list':
                return array('status' => 'success', 'data' => $service->listSuppliers($_GET['search'] ?? ''));
            case 'save':
                return $service->saveSupplier($_POST);
            case 'delete':
                return $service->deleteSupplier((int) ($_POST['id'] ?? 0));
            case 'purchase_orders':
                return array('status' => 'success', 'data' => $service->listPurchaseOrders());
            case 'save_purchase_order':
                $payload = $_POST;
                if(isset($_POST['items_json'])){
                    $payload['items'] = json_decode($_POST['items_json'], true);
                }
                return $service->savePurchaseOrder($payload);
            case 'delete_purchase_order':
                return $service->deletePurchaseOrder((int) ($_POST['id'] ?? 0));
            default:
                http_response_code(404);
                return array('status' => 'failed', 'msg' => 'Supplier action not found.');
        }
    }

    protected function handleReports($action){
        if(!has_permission('reports.analytics') && !has_permission('reports.view')){
            http_response_code(403);
            return array('status' => 'failed', 'msg' => 'Unauthorized access to reports module.');
        }
        $service = new ReportService($this->db);
        $date_from = $_GET['date_from'] ?? date('Y-m-01');
        $date_to = $_GET['date_to'] ?? date('Y-m-d');
        switch($action){
            case 'dashboard':
                return array('status' => 'success', 'data' => $service->dashboard($date_from, $date_to));
            case 'sample_profit_query':
                return array('status' => 'success', 'query' => $service->sampleProfitQuery());
            case 'export_csv':
                $service->exportCsv($date_from, $date_to);
                return array('status' => 'success');
            default:
                http_response_code(404);
                return array('status' => 'failed', 'msg' => 'Report action not found.');
        }
    }
}
