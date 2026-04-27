<?php
require_once(__DIR__ . '/../auth.php');

abstract class BaseService {
    protected $db;

    public function __construct($db){
        $this->db = $db;
    }

    protected function clean($value){
        return trim((string) $value);
    }

    protected function fetchAll($sql, $types = '', $params = array()){
        $stmt = $this->db->prepare($sql);
        if(!$stmt){
            return array();
        }
        if($types !== '' && !empty($params)){
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
        $stmt->close();
        return $rows;
    }

    protected function fetchOne($sql, $types = '', $params = array()){
        $rows = $this->fetchAll($sql, $types, $params);
        return !empty($rows) ? $rows[0] : null;
    }

    protected function execute($sql, $types = '', $params = array()){
        $stmt = $this->db->prepare($sql);
        if(!$stmt){
            return false;
        }
        if($types !== '' && !empty($params)){
            $stmt->bind_param($types, ...$params);
        }
        $status = $stmt->execute();
        $insert_id = $this->db->insert_id;
        $stmt->close();
        return $status ? $insert_id : false;
    }

    protected function respond($status, $data = array(), $code = 200){
        http_response_code($code);
        return array_merge(array('status' => $status), $data);
    }
}
