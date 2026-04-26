<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('customers.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage customers.</div>');
}

$customer = array('customer_id' => '', 'name' => '', 'phone' => '', 'email' => '', 'address' => '', 'status' => 1);
if(isset($_GET['id'])){
    $stmt = $conn->prepare("SELECT * FROM customers WHERE customer_id = ? LIMIT 1");
    if($stmt){
        $id = (int) $_GET['id'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $customer = $result ? $result->fetch_assoc() : $customer;
        $stmt->close();
    }
}
?>
<div class="container-fluid">
    <form id="customer-form">
        <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer['customer_id']) ?>">
        <div class="mb-2">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($customer['name']) ?>" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($customer['phone']) ?>">
        </div>
        <div class="mb-2">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($customer['email']) ?>">
        </div>
        <div class="mb-2">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control rounded-0" rows="3"><?php echo htmlspecialchars($customer['address']) ?></textarea>
        </div>
        <div class="mb-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select form-select-sm rounded-0">
                <option value="1" <?php echo (int) $customer['status'] === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?php echo (int) $customer['status'] === 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
    </form>
</div>
<script>
$(function(){
    $('#customer-form').submit(function(e){
        e.preventDefault()
        $.post('./api/index.php?module=customers&action=save',$(this).serialize(),function(resp){
            if(resp.status === 'success'){
                $('#uni_modal').on('hide.bs.modal',function(){ location.reload() })
                $('#uni_modal').modal('hide')
            }else{
                alert(resp.msg || 'Unable to save customer.')
            }
        },'json').fail(function(){
            alert('An error occurred.')
        })
    })
})
</script>
