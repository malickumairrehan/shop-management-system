<?php
require_once(__DIR__ . '/BaseService.php');

class StaffService extends BaseService {
    public function listStaff($search = ''){
        $search = '%' . $this->clean($search) . '%';
        return $this->fetchAll("
            SELECT sp.*, s.name as store_name, u.username
            FROM staff_profiles sp
            LEFT JOIN stores s ON s.store_id = sp.store_id
            LEFT JOIN user_list u ON u.user_id = sp.user_id
            WHERE sp.name LIKE ? OR sp.role_title LIKE ? OR COALESCE(sp.contact_no, '') LIKE ?
            ORDER BY sp.name ASC
        ", 'sss', array($search, $search, $search));
    }

    public function saveStaff($data){
        $id = isset($data['staff_id']) ? (int) $data['staff_id'] : 0;
        $name = $this->clean($data['name'] ?? '');
        $role_title = $this->clean($data['role_title'] ?? '');
        $salary = isset($data['salary']) ? (double) $data['salary'] : 0;
        $contact_no = $this->clean($data['contact_no'] ?? '');
        $email = $this->clean($data['email'] ?? '');
        $address = $this->clean($data['address'] ?? '');
        $store_id = isset($data['store_id']) ? (int) $data['store_id'] : null;
        $user_id = isset($data['user_id']) && $data['user_id'] !== '' ? (int) $data['user_id'] : null;
        $status = isset($data['status']) ? (int) $data['status'] : 1;

        if($name === '' || $role_title === ''){
            return $this->respond('failed', array('msg' => 'Staff name and role are required.'), 422);
        }

        if($id > 0){
            $ok = $this->execute("UPDATE staff_profiles SET user_id = ?, store_id = ?, name = ?, role_title = ?, salary = ?, contact_no = ?, email = ?, address = ?, status = ? WHERE staff_id = ?", 'iissdsssii', array($user_id, $store_id, $name, $role_title, $salary, $contact_no, $email, $address, $status, $id));
            return $ok !== false ? $this->respond('success', array('msg' => 'Staff updated successfully.')) : $this->respond('failed', array('msg' => 'Unable to update staff.'), 500);
        }

        $new_id = $this->execute("INSERT INTO staff_profiles (user_id, store_id, name, role_title, salary, contact_no, email, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", 'iissdsssi', array($user_id, $store_id, $name, $role_title, $salary, $contact_no, $email, $address, $status));
        return $new_id !== false ? $this->respond('success', array('msg' => 'Staff created successfully.', 'staff_id' => $new_id)) : $this->respond('failed', array('msg' => 'Unable to create staff.'), 500);
    }

    public function deleteStaff($id){
        $ok = $this->execute("DELETE FROM staff_profiles WHERE staff_id = ?", 'i', array((int) $id));
        return $ok !== false ? $this->respond('success', array('msg' => 'Staff deleted successfully.')) : $this->respond('failed', array('msg' => 'Unable to delete staff.'), 500);
    }

    public function listShifts(){
        return $this->fetchAll("
            SELECT ss.*, sp.name as staff_name, s.name as store_name
            FROM staff_shifts ss
            INNER JOIN staff_profiles sp ON sp.staff_id = ss.staff_id
            LEFT JOIN stores s ON s.store_id = ss.store_id
            ORDER BY ss.shift_date DESC, ss.start_time DESC
        ");
    }

    public function saveShift($data){
        $id = isset($data['shift_id']) ? (int) $data['shift_id'] : 0;
        $staff_id = isset($data['staff_id']) ? (int) $data['staff_id'] : 0;
        $store_id = isset($data['store_id']) && $data['store_id'] !== '' ? (int) $data['store_id'] : null;
        $shift_date = $this->clean($data['shift_date'] ?? '');
        $start_time = $this->clean($data['start_time'] ?? '');
        $end_time = $this->clean($data['end_time'] ?? '');
        $notes = $this->clean($data['notes'] ?? '');
        $status = $this->clean($data['status'] ?? 'scheduled');

        if($staff_id <= 0 || $shift_date === '' || $start_time === '' || $end_time === ''){
            return $this->respond('failed', array('msg' => 'Staff, shift date, and time range are required.'), 422);
        }

        if($id > 0){
            $ok = $this->execute("UPDATE staff_shifts SET staff_id = ?, store_id = ?, shift_date = ?, start_time = ?, end_time = ?, notes = ?, status = ? WHERE shift_id = ?", 'iisssssi', array($staff_id, $store_id, $shift_date, $start_time, $end_time, $notes, $status, $id));
            return $ok !== false ? $this->respond('success', array('msg' => 'Shift updated successfully.')) : $this->respond('failed', array('msg' => 'Unable to update shift.'), 500);
        }

        $new_id = $this->execute("INSERT INTO staff_shifts (staff_id, store_id, shift_date, start_time, end_time, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?)", 'iisssss', array($staff_id, $store_id, $shift_date, $start_time, $end_time, $notes, $status));
        return $new_id !== false ? $this->respond('success', array('msg' => 'Shift created successfully.', 'shift_id' => $new_id)) : $this->respond('failed', array('msg' => 'Unable to create shift.'), 500);
    }

    public function deleteShift($id){
        $ok = $this->execute("DELETE FROM staff_shifts WHERE shift_id = ?", 'i', array((int) $id));
        return $ok !== false ? $this->respond('success', array('msg' => 'Shift deleted successfully.')) : $this->respond('failed', array('msg' => 'Unable to delete shift.'), 500);
    }

    public function listAttendance(){
        return $this->fetchAll("
            SELECT al.*, sp.name as staff_name, s.name as store_name
            FROM attendance_logs al
            INNER JOIN staff_profiles sp ON sp.staff_id = al.staff_id
            LEFT JOIN stores s ON s.store_id = al.store_id
            ORDER BY al.attendance_date DESC, al.check_in DESC
        ");
    }

    public function saveAttendance($data){
        $id = isset($data['attendance_id']) ? (int) $data['attendance_id'] : 0;
        $staff_id = isset($data['staff_id']) ? (int) $data['staff_id'] : 0;
        $shift_id = isset($data['shift_id']) && $data['shift_id'] !== '' ? (int) $data['shift_id'] : null;
        $store_id = isset($data['store_id']) && $data['store_id'] !== '' ? (int) $data['store_id'] : null;
        $attendance_date = $this->clean($data['attendance_date'] ?? '');
        $check_in = $this->clean($data['check_in'] ?? '');
        $check_out = $this->clean($data['check_out'] ?? '');
        $status = $this->clean($data['status'] ?? 'present');
        $remarks = $this->clean($data['remarks'] ?? '');

        if($staff_id <= 0 || $attendance_date === ''){
            return $this->respond('failed', array('msg' => 'Staff and attendance date are required.'), 422);
        }

        if($id > 0){
            $ok = $this->execute("UPDATE attendance_logs SET staff_id = ?, shift_id = ?, store_id = ?, attendance_date = ?, check_in = ?, check_out = ?, status = ?, remarks = ? WHERE attendance_id = ?", 'iiisssssi', array($staff_id, $shift_id, $store_id, $attendance_date, $check_in ?: null, $check_out ?: null, $status, $remarks, $id));
            return $ok !== false ? $this->respond('success', array('msg' => 'Attendance updated successfully.')) : $this->respond('failed', array('msg' => 'Unable to update attendance.'), 500);
        }

        $new_id = $this->execute("INSERT INTO attendance_logs (staff_id, shift_id, store_id, attendance_date, check_in, check_out, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 'iiisssss', array($staff_id, $shift_id, $store_id, $attendance_date, $check_in ?: null, $check_out ?: null, $status, $remarks));
        return $new_id !== false ? $this->respond('success', array('msg' => 'Attendance recorded successfully.', 'attendance_id' => $new_id)) : $this->respond('failed', array('msg' => 'Unable to record attendance.'), 500);
    }

    public function deleteAttendance($id){
        $ok = $this->execute("DELETE FROM attendance_logs WHERE attendance_id = ?", 'i', array((int) $id));
        return $ok !== false ? $this->respond('success', array('msg' => 'Attendance deleted successfully.')) : $this->respond('failed', array('msg' => 'Unable to delete attendance.'), 500);
    }
}
