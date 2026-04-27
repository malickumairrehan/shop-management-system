<?php
require_once(__DIR__ . '/BaseService.php');

class CustomerService extends BaseService {
    public function list($search = ''){
        $search = '%' . $this->clean($search) . '%';
        return $this->fetchAll("
            SELECT c.*,
                COALESCE(SUM(lp.points), 0) as current_points,
                COALESCE(SUM(t.total), 0) as lifetime_value,
                MAX(t.date_added) as last_purchase,
                COUNT(DISTINCT t.transaction_id) as total_orders
            FROM customers c
            LEFT JOIN loyalty_points lp ON lp.customer_id = c.customer_id
            LEFT JOIN transaction_list t ON t.customer_id = c.customer_id
            WHERE c.name LIKE ? OR COALESCE(c.phone, '') LIKE ? OR COALESCE(c.email, '') LIKE ? OR c.customer_code LIKE ?
            GROUP BY c.customer_id
            ORDER BY c.name ASC
        ", 'ssss', array($search, $search, $search, $search));
    }

    public function get($id){
        $customer = $this->fetchOne("
            SELECT c.*,
                COALESCE(SUM(lp.points), 0) as current_points,
                COALESCE(SUM(t.total), 0) as lifetime_value,
                COUNT(DISTINCT t.transaction_id) as total_orders
            FROM customers c
            LEFT JOIN loyalty_points lp ON lp.customer_id = c.customer_id
            LEFT JOIN transaction_list t ON t.customer_id = c.customer_id
            WHERE c.customer_id = ?
            GROUP BY c.customer_id
        ", 'i', array((int) $id));
        if(!$customer){
            return null;
        }

        $customer['tier_name'] = $this->resolveTier((double) $customer['lifetime_value']);
        $customer['transactions'] = $this->fetchAll("
            SELECT tl.*, s.name as store_name
            FROM transaction_list tl
            LEFT JOIN stores s ON s.store_id = tl.store_id
            WHERE tl.customer_id = ?
            ORDER BY tl.date_added DESC
        ", 'i', array((int) $id));
        $customer['loyalty_history'] = $this->fetchAll("
            SELECT * FROM loyalty_points WHERE customer_id = ? ORDER BY date_created DESC
        ", 'i', array((int) $id));
        return $customer;
    }

    public function save($data){
        $id = isset($data['customer_id']) ? (int) $data['customer_id'] : 0;
        $name = $this->clean($data['name'] ?? '');
        $phone = $this->clean($data['phone'] ?? '');
        $email = $this->clean($data['email'] ?? '');
        $address = $this->clean($data['address'] ?? '');
        $status = isset($data['status']) ? (int) $data['status'] : 1;

        if($name === ''){
            return $this->respond('failed', array('msg' => 'Customer name is required.'), 422);
        }

        if($id > 0){
            $ok = $this->execute("UPDATE customers SET name = ?, phone = ?, email = ?, address = ?, status = ? WHERE customer_id = ?", 'ssssii', array($name, $phone, $email, $address, $status, $id));
            return $ok !== false ? $this->respond('success', array('msg' => 'Customer updated successfully.')) : $this->respond('failed', array('msg' => 'Unable to update customer.'), 500);
        }

        $code = 'CUST-' . date('YmdHis');
        $new_id = $this->execute("INSERT INTO customers (customer_code, name, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?)", 'sssssi', array($code, $name, $phone, $email, $address, $status));
        return $new_id !== false ? $this->respond('success', array('msg' => 'Customer created successfully.', 'customer_id' => $new_id)) : $this->respond('failed', array('msg' => 'Unable to create customer.'), 500);
    }

    public function delete($id){
        $ok = $this->execute("DELETE FROM customers WHERE customer_id = ?", 'i', array((int) $id));
        return $ok !== false ? $this->respond('success', array('msg' => 'Customer deleted successfully.')) : $this->respond('failed', array('msg' => 'Unable to delete customer.'), 500);
    }

    public function quickLookup(){
        return $this->fetchAll("
            SELECT c.customer_id, c.customer_code, c.name,
                COALESCE(SUM(lp.points), 0) as current_points
            FROM customers c
            LEFT JOIN loyalty_points lp ON lp.customer_id = c.customer_id
            WHERE c.status = 1
            GROUP BY c.customer_id
            ORDER BY c.name ASC
        ");
    }

    protected function resolveTier($lifetime_value){
        if($lifetime_value >= 100000){
            return 'Gold';
        }
        if($lifetime_value >= 50000){
            return 'Silver';
        }
        return 'Bronze';
    }
}
