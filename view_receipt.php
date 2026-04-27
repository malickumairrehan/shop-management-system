<?php
require_once("auth.php");
ensure_authenticated($conn);

$transaction_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$transaction = null;
if($transaction_id > 0){
    $stmt = $conn->prepare("SELECT tl.*, c.name as customer_name, c.customer_code, s.name as store_name, u.fullname as cashier_name
        FROM `transaction_list` tl
        LEFT JOIN customers c ON c.customer_id = tl.customer_id
        LEFT JOIN stores s ON s.store_id = tl.store_id
        LEFT JOIN user_list u ON u.user_id = tl.user_id
        WHERE tl.`transaction_id` = ? LIMIT 1");
    if($stmt){
        $stmt->bind_param('i', $transaction_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $transaction = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }
}

if(!$transaction){
    exit('<div class="alert alert-danger mb-0">Transaction not found.</div>');
}
if(!can_view_report_scope('all') && (int) $transaction['user_id'] !== (int) $_SESSION['user_id']){
    exit('<div class="alert alert-danger mb-0">You are not authorized to view this receipt.</div>');
}

$shop_name = get_system_setting($conn, 'shop_name', 'Shop Management System');
$receipt_footer = get_system_setting($conn, 'receipt_footer', 'Thank you');
$receipt_footer_urdu = get_system_setting($conn, 'receipt_footer_urdu', 'شکریہ');
$printer_type = get_system_setting($conn, 'default_printer_type', 'browser');
$paper_width = (int) get_system_setting($conn, 'thermal_paper_width', '80');
$show_urdu_names = setting_enabled($conn, 'enable_urdu_font');

$item_stmt = $conn->prepare("SELECT i.*, p.name as pname, p.name_urdu, p.product_code FROM `transaction_items` i INNER JOIN `product_list` p ON i.product_id = p.product_id WHERE `transaction_id` = ?");
$items = array();
if($item_stmt){
    $item_stmt->bind_param('i', $transaction_id);
    $item_stmt->execute();
    $result = $item_stmt->get_result();
    while($result && $row = $result->fetch_assoc()){
        $items[] = $row;
    }
    $item_stmt->close();
}
?>
<style>
    #uni_modal .modal-footer{
        display:none !important;
    }
</style>
<div class="container-fluid">
    <div id="receipt-print-root" class="receipt-shell thermal-width print-scope" style="--receipt-width-mm: <?php echo $paper_width ?>mm;">
        <div class="receipt-header">
            <div class="fw-bold fs-5"><?php echo htmlspecialchars($shop_name, ENT_QUOTES) ?></div>
            <div class="small">80mm Receipt</div>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-meta">
            <div class="receipt-row">
                <span class="label">Receipt No</span>
                <span class="value"><?php echo htmlspecialchars($transaction['receipt_no'], ENT_QUOTES) ?></span>
            </div>
            <div class="receipt-row">
                <span class="label">Date & Time</span>
                <span class="value"><?php echo date("Y-m-d h:i A", strtotime($transaction['date_added'])) ?></span>
            </div>
            <div class="receipt-row">
                <span class="label">Store</span>
                <span class="value"><?php echo htmlspecialchars($transaction['store_name'] ?: 'Main Store', ENT_QUOTES) ?></span>
            </div>
            <div class="receipt-row">
                <span class="label">Cashier</span>
                <span class="value"><?php echo htmlspecialchars($transaction['cashier_name'] ?: 'N/A', ENT_QUOTES) ?></span>
            </div>
            <?php if(!empty($transaction['customer_name'])): ?>
            <div class="receipt-row">
                <span class="label">Customer</span>
                <span class="value"><?php echo htmlspecialchars($transaction['customer_code'] . ' - ' . $transaction['customer_name'], ENT_QUOTES) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-items">
            <?php foreach($items as $item): ?>
            <div class="receipt-item">
                <div class="receipt-row">
                    <div class="label">
                        <div class="receipt-item-name"><?php echo htmlspecialchars($item['pname']) ?></div>
                        <?php if($show_urdu_names && !empty(trim((string) $item['name_urdu']))): ?>
                        <div class="receipt-item-name urdu-text"><?php echo htmlspecialchars($item['name_urdu']) ?></div>
                        <?php endif; ?>
                        <div class="small text-muted"><?php echo htmlspecialchars($item['product_code']) ?></div>
                    </div>
                    <div class="value"><?php echo format_num($item['quantity']) ?> x <?php echo format_num($item['price'], 2) ?></div>
                </div>
                <div class="receipt-row">
                    <span class="label small text-muted">Line Total</span>
                    <span class="value"><?php echo format_num($item['price'] * $item['quantity'], 2) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-summary">
            <div class="receipt-row">
                <span class="label">Subtotal</span>
                <span class="value"><?php echo format_num($transaction['subtotal'] > 0 ? $transaction['subtotal'] : $transaction['total'], 2) ?></span>
            </div>
            <div class="receipt-row">
                <span class="label">Discount</span>
                <span class="value"><?php echo format_num($transaction['discount_amount'], 2) ?></span>
            </div>
            <div class="receipt-row">
                <span class="label">Tax (12%)</span>
                <span class="value"><?php echo format_num(($transaction['subtotal'] > 0 ? $transaction['subtotal'] : $transaction['total']) * .12, 2) ?></span>
            </div>
            <div class="receipt-row receipt-total">
                <span class="label">TOTAL</span>
                <span class="value"><?php echo format_num($transaction['total'], 2) ?></span>
            </div>
            <?php if((float) $transaction['points_redeemed'] > 0): ?>
            <div class="receipt-row">
                <span class="label">Points Redeemed</span>
                <span class="value"><?php echo format_num($transaction['points_redeemed']) ?></span>
            </div>
            <?php endif; ?>
            <?php if((float) $transaction['points_earned'] > 0): ?>
            <div class="receipt-row">
                <span class="label">Points Earned</span>
                <span class="value"><?php echo format_num($transaction['points_earned']) ?></span>
            </div>
            <?php endif; ?>
            <div class="receipt-row">
                <span class="label">Tendered</span>
                <span class="value"><?php echo format_num($transaction['tendered_amount'], 2) ?></span>
            </div>
            <div class="receipt-row">
                <span class="label">Change</span>
                <span class="value"><?php echo format_num($transaction['change'], 2) ?></span>
            </div>
        </div>

        <div class="receipt-divider"></div>

        <div class="receipt-footer">
            <div><?php echo htmlspecialchars($receipt_footer, ENT_QUOTES) ?></div>
            <?php if($show_urdu_names): ?>
            <div class="urdu-text"><?php echo htmlspecialchars($receipt_footer_urdu, ENT_QUOTES) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="w-100 d-flex justify-content-end mt-3 receipt-print-actions">
        <?php if(isset($_GET['view_only']) && $_GET['view_only'] == true && has_permission('sales.manage') && can_view_report_scope('all')): ?>
        <button class="btn btn-sm btn-danger me-2 rounded-0" type="button" id="delete_data"><i class="fa fa-trash"></i> Delete</button>
        <?php endif; ?>
        <button class="btn btn-sm btn-success me-2 rounded-0" type="button" id="print_receipt"><i class="fa fa-print"></i> <?php echo $printer_type === 'thermal' ? 'Thermal Print' : 'Browser Print' ?></button>
        <button class="btn btn-sm btn-info text-light me-2 rounded-0" type="button" id="image_print_receipt"><i class="fa fa-image"></i> Image Print</button>
        <button class="btn btn-sm btn-dark rounded-0" type="button" data-bs-dismiss="modal">Close</button>
    </div>
</div>
<script>
    $(function(){
        var printOptions = {
            title: 'Receipt #<?php echo htmlspecialchars($transaction['receipt_no'], ENT_QUOTES) ?>',
            printerType: '<?php echo $printer_type === 'thermal' ? 'thermal' : 'browser' ?>'
        }

        $('#print_receipt').click(function(){
            window.receiptPrinter.print('receipt-print-root', printOptions)
        })

        $('#image_print_receipt').click(function(){
            window.receiptPrinter.printAsImage('receipt-print-root', {
                title: 'Thermal Receipt #<?php echo htmlspecialchars($transaction['receipt_no'], ENT_QUOTES) ?>'
            })
        })

        $('#delete_data').click(function(){
            _conf("Are you sure to delete <b><?php echo htmlspecialchars($transaction['receipt_no'], ENT_QUOTES) ?></b>?",'delete_data',['<?php echo $transaction_id ?>'])
        })
    })
    function delete_data($id){
        $('#confirm_modal button').attr('disabled',true)
        $.ajax({
            url:'./Actions.php?a=delete_transaction',
            method:'POST',
            data:{id:$id},
            dataType:'JSON',
            error:err=>{
                console.log(err)
                alert("An error occurred.")
                $('#confirm_modal button').attr('disabled',false)
            },
            success:function(resp){
                if(resp.status == 'success'){
                    location.reload()
                }else{
                    alert(resp.msg || "An error occurred.")
                    $('#confirm_modal button').attr('disabled',false)
                }
            }
        })
    }
</script>
