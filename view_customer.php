<?php
require_once('auth.php');
require_once(__DIR__ . '/modules/services/CustomerService.php');
ensure_authenticated($conn);
if(!has_permission('customers.view')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to view customers.</div>');
}

$customer_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$service = new CustomerService($conn);
$customer = $service->get($customer_id);
if(!$customer){
    exit('<div class="alert alert-danger mb-0">Customer not found.</div>');
}
?>
<style>#uni_modal .modal-footer{display:none !important;}</style>
<div class="container-fluid">
    <div class="mb-3">
        <div><b><?php echo htmlspecialchars($customer['name']) ?></b></div>
        <div><?php echo htmlspecialchars($customer['customer_code']) ?></div>
        <div><?php echo htmlspecialchars($customer['phone']) ?> | <?php echo htmlspecialchars($customer['email']) ?></div>
        <div><?php echo nl2br(htmlspecialchars($customer['address'])) ?></div>
        <div class="mt-2">
            <span class="badge bg-primary">Points: <?php echo format_num($customer['current_points']) ?></span>
            <span class="badge bg-success">Tier: <?php echo htmlspecialchars($customer['tier_name']) ?></span>
            <span class="badge bg-dark">Orders: <?php echo format_num($customer['total_orders']) ?></span>
        </div>
    </div>
    <h6>Purchase History</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead><tr><th>Date</th><th>Receipt</th><th>Store</th><th>Total</th><th>Points</th></tr></thead>
            <tbody>
                <?php foreach($customer['transactions'] as $transaction): ?>
                <tr>
                    <td><?php echo date('Y-m-d', strtotime($transaction['date_added'])) ?></td>
                    <td><?php echo htmlspecialchars($transaction['receipt_no']) ?></td>
                    <td><?php echo htmlspecialchars($transaction['store_name']) ?></td>
                    <td class="text-end"><?php echo format_num($transaction['total'], 2) ?></td>
                    <td class="text-end"><?php echo format_num($transaction['points_earned'] - $transaction['points_redeemed']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <h6 class="mt-3">Loyalty Ledger</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead><tr><th>Date</th><th>Type</th><th>Points</th><th>Remarks</th></tr></thead>
            <tbody>
                <?php foreach($customer['loyalty_history'] as $ledger): ?>
                <tr>
                    <td><?php echo date('Y-m-d H:i', strtotime($ledger['date_created'])) ?></td>
                    <td><?php echo htmlspecialchars($ledger['entry_type']) ?></td>
                    <td class="text-end"><?php echo format_num($ledger['points']) ?></td>
                    <td><?php echo htmlspecialchars($ledger['remarks']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
