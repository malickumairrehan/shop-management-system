<?php
require_once(__DIR__ . '/BaseService.php');

class SupplierService extends BaseService {
    public function listSuppliers($search = ''){
        $search = '%' . $this->clean($search) . '%';
        return $this->fetchAll("
            SELECT s.*, COUNT(DISTINCT po.purchase_order_id) as total_orders, COALESCE(SUM(po.total_amount), 0) as total_spend
            FROM suppliers s
            LEFT JOIN purchase_orders po ON po.supplier_id = s.supplier_id
            WHERE s.name LIKE ? OR COALESCE(s.company, '') LIKE ? OR COALESCE(s.phone, '') LIKE ?
            GROUP BY s.supplier_id
            ORDER BY s.name ASC
        ", 'sss', array($search, $search, $search));
    }

    public function saveSupplier($data){
        $id = isset($data['supplier_id']) ? (int) $data['supplier_id'] : 0;
        $supplier_code = $this->clean($data['supplier_code'] ?? '');
        $name = $this->clean($data['name'] ?? '');
        $company = $this->clean($data['company'] ?? '');
        $contact_person = $this->clean($data['contact_person'] ?? '');
        $phone = $this->clean($data['phone'] ?? '');
        $email = $this->clean($data['email'] ?? '');
        $address = $this->clean($data['address'] ?? '');
        $status = isset($data['status']) ? (int) $data['status'] : 1;

        if($supplier_code === '' || $name === ''){
            return $this->respond('failed', array('msg' => 'Supplier code and name are required.'), 422);
        }

        if($id > 0){
            $ok = $this->execute("UPDATE suppliers SET supplier_code = ?, name = ?, company = ?, contact_person = ?, phone = ?, email = ?, address = ?, status = ? WHERE supplier_id = ?", 'sssssssii', array($supplier_code, $name, $company, $contact_person, $phone, $email, $address, $status, $id));
            return $ok !== false ? $this->respond('success', array('msg' => 'Supplier updated successfully.')) : $this->respond('failed', array('msg' => 'Unable to update supplier.'), 500);
        }

        $new_id = $this->execute("INSERT INTO suppliers (supplier_code, name, company, contact_person, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 'sssssssi', array($supplier_code, $name, $company, $contact_person, $phone, $email, $address, $status));
        return $new_id !== false ? $this->respond('success', array('msg' => 'Supplier created successfully.', 'supplier_id' => $new_id)) : $this->respond('failed', array('msg' => 'Unable to create supplier.'), 500);
    }

    public function deleteSupplier($id){
        $ok = $this->execute("DELETE FROM suppliers WHERE supplier_id = ?", 'i', array((int) $id));
        return $ok !== false ? $this->respond('success', array('msg' => 'Supplier deleted successfully.')) : $this->respond('failed', array('msg' => 'Unable to delete supplier.'), 500);
    }

    public function listPurchaseOrders(){
        return $this->fetchAll("
            SELECT po.*, s.name as supplier_name, st.name as store_name
            FROM purchase_orders po
            INNER JOIN suppliers s ON s.supplier_id = po.supplier_id
            LEFT JOIN stores st ON st.store_id = po.store_id
            ORDER BY po.order_date DESC, po.purchase_order_id DESC
        ");
    }

    public function savePurchaseOrder($data){
        $id = isset($data['purchase_order_id']) ? (int) $data['purchase_order_id'] : 0;
        $po_number = $this->clean($data['po_number'] ?? '');
        $supplier_id = isset($data['supplier_id']) ? (int) $data['supplier_id'] : 0;
        $store_id = isset($data['store_id']) && $data['store_id'] !== '' ? (int) $data['store_id'] : null;
        $order_date = $this->clean($data['order_date'] ?? date('Y-m-d'));
        $expected_date = $this->clean($data['expected_date'] ?? '');
        $status = $this->clean($data['status'] ?? 'draft');
        $notes = $this->clean($data['notes'] ?? '');
        $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();

        if($po_number === '' || $supplier_id <= 0){
            return $this->respond('failed', array('msg' => 'PO number and supplier are required.'), 422);
        }

        $total_amount = 0;
        foreach($items as $item){
            $qty = isset($item['quantity']) ? (double) $item['quantity'] : 0;
            $unit_cost = isset($item['unit_cost']) ? (double) $item['unit_cost'] : 0;
            $total_amount += ($qty * $unit_cost);
        }

        $this->db->begin_transaction();
        try {
            if($id > 0){
                $ok = $this->execute("UPDATE purchase_orders SET po_number = ?, supplier_id = ?, store_id = ?, order_date = ?, expected_date = ?, status = ?, total_amount = ?, notes = ? WHERE purchase_order_id = ?", 'siisssdsi', array($po_number, $supplier_id, $store_id, $order_date, $expected_date ?: null, $status, $total_amount, $notes, $id));
                if($ok === false){
                    throw new Exception('Unable to update purchase order.');
                }
                $this->execute("DELETE FROM purchase_order_items WHERE purchase_order_id = ?", 'i', array($id));
                $purchase_order_id = $id;
            }else{
                $purchase_order_id = $this->execute("INSERT INTO purchase_orders (po_number, supplier_id, store_id, order_date, expected_date, status, total_amount, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", 'siisssdsi', array($po_number, $supplier_id, $store_id, $order_date, $expected_date ?: null, $status, $total_amount, $notes, (int) $_SESSION['user_id']));
                if($purchase_order_id === false){
                    throw new Exception('Unable to create purchase order.');
                }
            }

            foreach($items as $item){
                $product_id = isset($item['product_id']) ? (int) $item['product_id'] : 0;
                $quantity = isset($item['quantity']) ? (double) $item['quantity'] : 0;
                $unit_cost = isset($item['unit_cost']) ? (double) $item['unit_cost'] : 0;
                if($product_id <= 0 || $quantity <= 0){
                    continue;
                }
                $line_total = $quantity * $unit_cost;
                $saved = $this->execute("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, unit_cost, line_total) VALUES (?, ?, ?, ?, ?)", 'iiddd', array($purchase_order_id, $product_id, $quantity, $unit_cost, $line_total));
                if($saved === false){
                    throw new Exception('Unable to save purchase order item.');
                }
            }

            $this->db->commit();
            return $this->respond('success', array('msg' => 'Purchase order saved successfully.', 'purchase_order_id' => $purchase_order_id));
        } catch(Exception $e){
            $this->db->rollback();
            return $this->respond('failed', array('msg' => $e->getMessage()), 500);
        }
    }

    public function deletePurchaseOrder($id){
        $this->db->begin_transaction();
        try {
            $this->execute("DELETE FROM purchase_order_items WHERE purchase_order_id = ?", 'i', array((int) $id));
            $ok = $this->execute("DELETE FROM purchase_orders WHERE purchase_order_id = ?", 'i', array((int) $id));
            if($ok === false){
                throw new Exception('Unable to delete purchase order.');
            }
            $this->db->commit();
            return $this->respond('success', array('msg' => 'Purchase order deleted successfully.'));
        } catch(Exception $e){
            $this->db->rollback();
            return $this->respond('failed', array('msg' => $e->getMessage()), 500);
        }
    }
}
