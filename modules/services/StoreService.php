<?php
require_once(__DIR__ . '/BaseService.php');

class StoreService extends BaseService {
    public function listStores($search = ''){
        $search = '%' . $this->clean($search) . '%';
        return $this->fetchAll("
            SELECT s.*,
                COUNT(DISTINCT si.product_id) as product_count,
                COALESCE(SUM(si.quantity), 0) as total_inventory
            FROM stores s
            LEFT JOIN store_inventory si ON si.store_id = s.store_id
            WHERE s.name LIKE ? OR s.store_code LIKE ? OR COALESCE(s.phone, '') LIKE ?
            GROUP BY s.store_id
            ORDER BY s.name ASC
        ", 'sss', array($search, $search, $search));
    }

    public function saveStore($data){
        $id = isset($data['store_id']) ? (int) $data['store_id'] : 0;
        $store_code = $this->clean($data['store_code'] ?? '');
        $name = $this->clean($data['name'] ?? '');
        $phone = $this->clean($data['phone'] ?? '');
        $email = $this->clean($data['email'] ?? '');
        $address = $this->clean($data['address'] ?? '');
        $manager_name = $this->clean($data['manager_name'] ?? '');
        $status = isset($data['status']) ? (int) $data['status'] : 1;

        if($store_code === '' || $name === ''){
            return $this->respond('failed', array('msg' => 'Store code and name are required.'), 422);
        }

        if($id > 0){
            $ok = $this->execute("UPDATE stores SET store_code = ?, name = ?, phone = ?, email = ?, address = ?, manager_name = ?, status = ? WHERE store_id = ?", 'ssssssii', array($store_code, $name, $phone, $email, $address, $manager_name, $status, $id));
            return $ok !== false ? $this->respond('success', array('msg' => 'Store updated successfully.')) : $this->respond('failed', array('msg' => 'Unable to update store.'), 500);
        }

        $new_id = $this->execute("INSERT INTO stores (store_code, name, phone, email, address, manager_name, status) VALUES (?, ?, ?, ?, ?, ?, ?)", 'ssssssi', array($store_code, $name, $phone, $email, $address, $manager_name, $status));
        return $new_id !== false ? $this->respond('success', array('msg' => 'Store created successfully.', 'store_id' => $new_id)) : $this->respond('failed', array('msg' => 'Unable to create store.'), 500);
    }

    public function deleteStore($id){
        $ok = $this->execute("DELETE FROM stores WHERE store_id = ?", 'i', array((int) $id));
        return $ok !== false ? $this->respond('success', array('msg' => 'Store deleted successfully.')) : $this->respond('failed', array('msg' => 'Unable to delete store.'), 500);
    }

    public function inventoryOverview(){
        return $this->fetchAll("
            SELECT si.*, s.name as store_name, p.name as product_name
            FROM store_inventory si
            INNER JOIN stores s ON s.store_id = si.store_id
            INNER JOIN product_list p ON p.product_id = si.product_id
            ORDER BY s.name ASC, p.name ASC
        ");
    }

    public function listTransfers(){
        return $this->fetchAll("
            SELECT st.*, p.name as product_name, fs.name as from_store_name, ts.name as to_store_name
            FROM stock_transfers st
            INNER JOIN product_list p ON p.product_id = st.product_id
            INNER JOIN stores fs ON fs.store_id = st.from_store_id
            INNER JOIN stores ts ON ts.store_id = st.to_store_id
            ORDER BY st.transfer_date DESC
        ");
    }

    public function saveTransfer($data){
        $product_id = isset($data['product_id']) ? (int) $data['product_id'] : 0;
        $from_store_id = isset($data['from_store_id']) ? (int) $data['from_store_id'] : 0;
        $to_store_id = isset($data['to_store_id']) ? (int) $data['to_store_id'] : 0;
        $quantity = isset($data['quantity']) ? (double) $data['quantity'] : 0;
        $remarks = $this->clean($data['remarks'] ?? '');

        if($product_id <= 0 || $from_store_id <= 0 || $to_store_id <= 0 || $quantity <= 0){
            return $this->respond('failed', array('msg' => 'Product, stores, and transfer quantity are required.'), 422);
        }
        if($from_store_id === $to_store_id){
            return $this->respond('failed', array('msg' => 'Transfer stores must be different.'), 422);
        }

        $from_inventory = $this->fetchOne("SELECT quantity FROM store_inventory WHERE store_id = ? AND product_id = ?", 'ii', array($from_store_id, $product_id));
        if(!$from_inventory || (double) $from_inventory['quantity'] < $quantity){
            return $this->respond('failed', array('msg' => 'Insufficient source-store stock for this transfer.'), 422);
        }

        $this->db->begin_transaction();
        try {
            $transfer_id = $this->execute("INSERT INTO stock_transfers (product_id, from_store_id, to_store_id, quantity, remarks, created_by) VALUES (?, ?, ?, ?, ?, ?)", 'iiidsi', array($product_id, $from_store_id, $to_store_id, $quantity, $remarks, (int) $_SESSION['user_id']));
            if($transfer_id === false){
                throw new Exception('Unable to save stock transfer.');
            }
            $this->execute("UPDATE store_inventory SET quantity = quantity - ?, suggested_reorder_qty = GREATEST(reorder_level - (quantity - ?), 0) WHERE store_id = ? AND product_id = ?", 'ddii', array($quantity, $quantity, $from_store_id, $product_id));
            $target = $this->fetchOne("SELECT inventory_id FROM store_inventory WHERE store_id = ? AND product_id = ?", 'ii', array($to_store_id, $product_id));
            if($target){
                $this->execute("UPDATE store_inventory SET quantity = quantity + ? WHERE store_id = ? AND product_id = ?", 'dii', array($quantity, $to_store_id, $product_id));
            }else{
                $product = $this->fetchOne("SELECT alert_restock FROM product_list WHERE product_id = ?", 'i', array($product_id));
                $reorder = $product ? (double) $product['alert_restock'] : 0;
                $this->execute("INSERT INTO store_inventory (store_id, product_id, quantity, reorder_level, suggested_reorder_qty) VALUES (?, ?, ?, ?, 0)", 'iidd', array($to_store_id, $product_id, $quantity, $reorder));
            }
            $this->db->commit();
            return $this->respond('success', array('msg' => 'Stock transferred successfully.'));
        } catch(Exception $e){
            $this->db->rollback();
            return $this->respond('failed', array('msg' => $e->getMessage()), 500);
        }
    }
}
