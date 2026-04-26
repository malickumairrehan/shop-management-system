<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('suppliers.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage purchase orders.</div>');
}
$suppliers = $conn->query("SELECT supplier_id, name FROM suppliers WHERE status = 1 ORDER BY name ASC");
$stores = $conn->query("SELECT store_id, name FROM stores WHERE status = 1 ORDER BY name ASC");
$products = $conn->query("SELECT product_id, product_code, name, cost, alert_restock FROM product_list WHERE delete_flag = 0 ORDER BY name ASC");
?>
<div class="container-fluid">
    <form id="purchase-order-form">
        <div class="row">
            <div class="col-md-6 mb-2"><label class="form-label">PO Number</label><input type="text" name="po_number" value="PO-<?php echo date('YmdHis') ?>" class="form-control form-control-sm rounded-0" required></div>
            <div class="col-md-6 mb-2"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select form-select-sm rounded-0"><?php while($supplier = $suppliers->fetch_assoc()): ?><option value="<?php echo $supplier['supplier_id'] ?>"><?php echo htmlspecialchars($supplier['name']) ?></option><?php endwhile; ?></select></div>
            <div class="col-md-6 mb-2"><label class="form-label">Store</label><select name="store_id" class="form-select form-select-sm rounded-0"><?php while($store = $stores->fetch_assoc()): ?><option value="<?php echo $store['store_id'] ?>"><?php echo htmlspecialchars($store['name']) ?></option><?php endwhile; ?></select></div>
            <div class="col-md-6 mb-2"><label class="form-label">Order Date</label><input type="date" name="order_date" value="<?php echo date('Y-m-d') ?>" class="form-control form-control-sm rounded-0"></div>
            <div class="col-md-6 mb-2"><label class="form-label">Expected Date</label><input type="date" name="expected_date" class="form-control form-control-sm rounded-0"></div>
            <div class="col-md-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm rounded-0"><option value="draft">Draft</option><option value="approved">Approved</option><option value="received">Received</option><option value="completed">Completed</option></select></div>
            <div class="col-12 mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control rounded-0" rows="2"></textarea></div>
        </div>
        <hr>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">Items</h6>
            <button type="button" class="btn btn-sm btn-dark rounded-0" id="add-po-item">Add Item</button>
        </div>
        <table class="table table-sm table-bordered" id="po-items-table">
            <thead><tr><th>Product</th><th>Qty</th><th>Unit Cost</th><th>Line Total</th><th>Remove</th></tr></thead>
            <tbody></tbody>
        </table>
    </form>
</div>
<script>
const productOptions = `<?php
    $opts = '';
    while($product = $products->fetch_assoc()){
        $opts .= '<option value="' . $product['product_id'] . '" data-cost="' . $product['cost'] . '" data-reorder="' . $product['alert_restock'] . '">' . htmlspecialchars($product['product_code'] . ' - ' . $product['name'], ENT_QUOTES) . '</option>';
    }
    echo $opts;
?>`;
function addPoItemRow(){
    const row = $('<tr>');
    row.append('<td><select class="form-select form-select-sm rounded-0 po-product">' + productOptions + '</select></td>');
    row.append('<td><input type="number" step="any" min="0" class="form-control form-control-sm rounded-0 po-qty" value="1"></td>');
    row.append('<td><input type="number" step="any" min="0" class="form-control form-control-sm rounded-0 po-cost" value="0"></td>');
    row.append('<td class="po-total text-end">0.00</td>');
    row.append('<td class="text-center"><button type="button" class="btn btn-danger btn-sm rounded-0 remove-po-item">X</button></td>');
    $('#po-items-table tbody').append(row);
    bindPoRow(row);
    row.find('.po-product').trigger('change');
}
function bindPoRow(row){
    row.find('.po-product').on('change',function(){
        row.find('.po-cost').val($(this).find(':selected').data('cost') || 0);
        computePoRow(row);
    });
    row.find('.po-qty, .po-cost').on('input',function(){ computePoRow(row); });
    row.find('.remove-po-item').on('click',function(){ row.remove(); });
}
function computePoRow(row){
    const qty = parseFloat(row.find('.po-qty').val() || 0);
    const cost = parseFloat(row.find('.po-cost').val() || 0);
    row.find('.po-total').text((qty * cost).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2}));
}
$(function(){
    addPoItemRow();
    $('#add-po-item').click(addPoItemRow);
    $('#purchase-order-form').submit(function(e){
        e.preventDefault();
        const items = [];
        $('#po-items-table tbody tr').each(function(){
            items.push({
                product_id: $(this).find('.po-product').val(),
                quantity: $(this).find('.po-qty').val(),
                unit_cost: $(this).find('.po-cost').val()
            });
        });
        const payload = $(this).serializeArray();
        payload.push({name:'items_json', value: JSON.stringify(items)});
        $.post('./api/index.php?module=suppliers&action=save_purchase_order', $.param(payload), function(resp){
            if(resp.status === 'success'){
                $('#uni_modal').on('hide.bs.modal',function(){ location.reload() });
                $('#uni_modal').modal('hide');
            }else{
                alert(resp.msg || 'Unable to save purchase order.');
            }
        },'json').fail(function(){ alert('An error occurred.') });
    });
})
</script>
