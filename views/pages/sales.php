<?php
$show_urdu_names = setting_enabled($conn, 'enable_urdu_font');
$default_store_id = (int) get_system_setting($conn, 'default_store_id', 1);
$loyalty_points_rate = (float) get_system_setting($conn, 'loyalty_points_rate', '1');
$loyalty_point_value = (float) get_system_setting($conn, 'loyalty_point_value', '1');

$stores = array();
$stores_qry = $conn->query("SELECT store_id, name, store_code FROM stores WHERE status = 1 ORDER BY name ASC");
while($stores_qry && $store = $stores_qry->fetch_assoc()){
    $stores[] = $store;
}

$customers = array();
$customer_points_map = array();
$customer_qry = $conn->query("
    SELECT c.customer_id, c.customer_code, c.name, COALESCE(SUM(lp.points), 0) as current_points
    FROM customers c
    LEFT JOIN loyalty_points lp ON lp.customer_id = c.customer_id
    WHERE c.status = 1
    GROUP BY c.customer_id
    ORDER BY c.name ASC
");
while($customer_qry && $customer = $customer_qry->fetch_assoc()){
    $customers[] = $customer;
    $customer_points_map[$customer['customer_id']] = (float) $customer['current_points'];
}

$inventory_map = array();
$inventory_qry = $conn->query("SELECT store_id, product_id, quantity FROM store_inventory");
while($inventory_qry && $inventory = $inventory_qry->fetch_assoc()){
    if(!isset($inventory_map[$inventory['store_id']])){
        $inventory_map[$inventory['store_id']] = array();
    }
    $inventory_map[$inventory['store_id']][$inventory['product_id']] = (float) $inventory['quantity'];
}
?>
<section class="page-section">
    <div class="page-hero">
        <h2>POS Workspace</h2>
        <p>Built for speed on counters, tablets, and laptops with bigger controls, better spacing, and a two-panel checkout flow.</p>
    </div>

    <form action="" id="transaction-form">
        <div class="sales-workspace">
            <div class="sales-catalog">
                <div class="sales-catalog-header">
                    <div class="page-toolbar">
                        <div>
                            <h3 class="mb-1 text-white">Browse Products</h3>
                            <p class="mb-0 text-white-50">Choose store inventory, find products quickly, and add them to the cart.</p>
                        </div>
                        <button class="btn btn-primary" id="transaction-save-btn" type="button">Save Transaction</button>
                    </div>
                </div>
                <div class="sales-catalog-body">
                    <div class="sales-meta-grid mb-3">
                        <div class="sales-meta-card">
                            <label class="form-label text-light">Store</label>
                            <select name="store_id" id="store_id" class="form-select form-select-sm rounded-0">
                                <?php foreach($stores as $store): ?>
                                <option value="<?php echo (int) $store['store_id'] ?>" <?php echo (int) $store['store_id'] === $default_store_id ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($store['store_code'] . ' - ' . $store['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sales-meta-card">
                            <label class="form-label text-light">Customer</label>
                            <select name="customer_id" id="customer_id" class="form-select form-select-sm rounded-0">
                                <option value="">Walk-in Customer</option>
                                <?php foreach($customers as $customer): ?>
                                <option value="<?php echo (int) $customer['customer_id'] ?>">
                                    <?php echo htmlspecialchars($customer['customer_code'] . ' - ' . $customer['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sales-meta-card">
                            <label class="form-label text-light">Redeem Points</label>
                            <input type="number" min="0" step="1" id="points_redeemed_input" name="points_redeemed" class="form-control form-control-sm rounded-0 text-end" value="0">
                            <div class="small text-light mt-2">Available: <span id="available_points">0</span></div>
                        </div>
                    </div>

                    <div class="surface-panel">
                        <div class="surface-panel-body">
                            <div class="page-toolbar mb-3">
                                <div>
                                    <label for="search" class="form-label mb-1">Search Products</label>
                                    <input type="text" autocomplete="off" class="form-control form-control-sm rounded-0" id="search" placeholder="Search by name, code, or category">
                                </div>
                            </div>
                            <div class="table-shell">
                                <div class="table-responsive">
                                    <table class="table table-hover table-striped mb-0" id="plist">
                                        <thead>
                                            <tr>
                                                <th>Category</th>
                                                <th>Product Code</th>
                                                <th>Product Name</th>
                                                <th>Price</th>
                                                <th>Available Quantity</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                                        $sql = "SELECT p.*, c.name as cname FROM `product_list` p INNER JOIN `category_list` c ON p.category_id = c.category_id WHERE p.status = 1 AND p.delete_flag = 0 ORDER BY p.`name` ASC";
                                        $qry = $conn->query($sql);
                                        while($row = $qry->fetch_assoc()):
                                            $default_qty = isset($inventory_map[$default_store_id][$row['product_id']]) ? (float) $inventory_map[$default_store_id][$row['product_id']] : 0;
                                        ?>
                                        <tr class="item <?php echo $default_qty < 50 ? 'bg-danger bg-opacity-25' : '' ?>" data-id="<?php echo $row['product_id'] ?>">
                                            <td class="cname"><?php echo htmlspecialchars($row['cname']) ?></td>
                                            <td class="pcode"><?php echo htmlspecialchars($row['product_code']) ?></td>
                                            <td class="name" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>" data-name-urdu="<?php echo htmlspecialchars($row['name_urdu'], ENT_QUOTES) ?>">
                                                <div class="product-name-stack mb-0">
                                                    <span><?php echo htmlspecialchars($row['name']) ?></span>
                                                    <?php if($show_urdu_names && !empty(trim((string) $row['name_urdu']))): ?>
                                                    <span class="product-name-urdu"><?php echo htmlspecialchars($row['name_urdu']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="text-end price"><?php echo format_num($row['price']) ?></td>
                                            <td class="text-end qty" data-default="<?php echo htmlspecialchars($default_qty) ?>"><?php echo format_num($default_qty) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sales-cart">
                <div class="sales-cart-header">
                    <div class="page-toolbar">
                        <div>
                            <h3 class="mb-1 text-white">Current Cart</h3>
                            <p class="mb-0 text-white-50">Review items, adjust quantity, and complete payment without leaving the screen.</p>
                        </div>
                        <button class="btn btn-danger btn-sm" type="button" id="remove-item" disabled onclick="remove_item()"><i class="fa fa-trash me-1"></i>Remove</button>
                    </div>
                </div>
                <div class="sales-cart-body">
                    <div class="table-shell mb-3">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-striped mb-0" id="item-list">
                                <thead>
                                    <tr>
                                        <th class="text-center">Qty</th>
                                        <th class="text-center">Product</th>
                                        <th class="text-center">Total</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="sales-summary-grid">
                        <div class="sales-summary-row">
                            <span>Sub-Total</span>
                            <span class="sales-summary-value" id="subTotal">0.00</span>
                        </div>
                        <div class="sales-summary-row">
                            <span>Discount</span>
                            <span class="sales-summary-value" id="discount_amount">0.00</span>
                        </div>
                        <div class="sales-summary-row">
                            <span>Tax (12%) Inclusive</span>
                            <span class="sales-summary-value" id="tax">0.00</span>
                        </div>
                        <div class="sales-summary-row">
                            <span>Points Earned</span>
                            <span class="sales-summary-value" id="points_earned">0</span>
                        </div>
                        <div class="sales-summary-row">
                            <span>Total</span>
                            <span class="sales-summary-value" id="total">0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" name="subtotal" value="0">
        <input type="hidden" name="discount_amount" value="0">
        <input type="hidden" name="points_earned" value="0">
        <input type="hidden" name="total" value="0">
        <input type="hidden" name="tendered_amount" value="0">
        <input type="hidden" name="change" value="0">
    </form>
</section>

<script>
const inventoryByStore = <?php echo json_encode($inventory_map) ?>;
const customerPointsMap = <?php echo json_encode($customer_points_map) ?>;
const loyaltyPointValue = <?php echo json_encode($loyalty_point_value) ?>;
const loyaltyPointsRate = <?php echo json_encode($loyalty_points_rate) ?>;

$(function(){
    $('#customer_id, #store_id').select2({
        width: '100%',
        dropdownParent: $('#page-container')
    })

    $('#search').on('input', function(){
        var search = $(this).val().toLowerCase()
        $('#plist tbody tr').each(function(){
            $(this).toggle($(this).text().toLowerCase().includes(search))
        })
    })

    $('#store_id').on('change', function(){
        updateInventoryDisplay()
        validateCartQuantities()
    })

    $('#customer_id, #points_redeemed_input').on('change input', function(){
        updateCustomerMeta()
        calculate_total()
    })

    $('#plist tbody tr').click(function(){
        var tr = $(this)
        var pid = tr.attr('data-id')
        var cname = tr.find('.cname').text()
        var pcode = tr.find('.pcode').text()
        var name = tr.find('.name').attr('data-name')
        var nameUrdu = tr.find('.name').attr('data-name-urdu')
        var price = tr.find('.price').text().replace(/,/gi,'')
        var availableQty = getAvailableStock(pid)
        var qty = 1

        if(availableQty <= 0){
            alert('Selected store does not have available stock for this product.')
            return false
        }

        var existingRow = $('#item-list tbody tr[data-id="' + pid + '"]')
        if(existingRow.length > 0){
            qty += parseFloat(existingRow.find('[name="quantity[]"]').val())
            if(qty > availableQty){
                alert('Quantity exceeds available stock for the selected store.')
                return false
            }
            existingRow.find('[name="quantity[]"]').val(qty).trigger('input')
            return false
        }

        var ntr = $("<tr tabindex='0'>")
        ntr.attr('data-id', pid)
        ntr.attr('data-max-stock', availableQty)
        ntr.append('<td class="align-middle"><input class="w-100 text-center form-control form-control-sm" type="number" name="quantity[]" min="1" value="' + qty + '"/>' +
            '<input type="hidden" name="product_id[]" value="' + pid + '"/>' +
            '<input type="hidden" name="price[]" value="' + price + '"/>' +
            '</td>')
        ntr.append('<td class="align-middle"><div class="fs-6 mb-0 lh-1">' + pcode + '<br/>' +
            '<span class="name">' + name + '</span>' + (nameUrdu ? '<br/><span class="name urdu-font rtl-text">' + nameUrdu + '</span>' : '') + '<br/>' +
            '<span class="small text-muted">' + cname + '</span><br/>' +
            '(<span class="price">' + parseFloat(price).toLocaleString('en-US', {style:'decimal', maximumFractionDigits:2}) + '</span>)</div>' +
            '</td>')
        ntr.append('<td class="align-middle text-end total">' + parseFloat(price).toLocaleString('en-US', {style:'decimal', maximumFractionDigits:2}) + '</td>')
        $('#item-list tbody').append(ntr)
        compute(ntr)
        calculate_total()
    })

    $('#transaction-save-btn').click(function(){
        if($('#item-list tbody tr').length <= 0){
            alert('Please add atleast 1 item first.')
            return false
        }
        if(!$('#store_id').val()){
            alert('Please select a store first.')
            return false
        }
        uni_modal('Payment', 'tender_amount.php?amount=' + $('[name="total"]').val())
    })

    $('#transaction-form').submit(function(e){
        e.preventDefault()
        $('#transaction-save-btn').attr('disabled', true)
        $('.pop_msg').remove()
        var form = $(this)
        var alertBox = $('<div>').addClass('pop_msg')
        $.ajax({
            url:'./Actions.php?a=save_transaction',
            data:new FormData($(this)[0]),
            cache:false,
            contentType:false,
            processData:false,
            method:'POST',
            type:'POST',
            dataType:'json',
            error:err=>{
                console.log(err)
                alertBox.addClass('alert alert-danger').text('An error occurred.')
                form.prepend(alertBox)
                alertBox.show('slow')
                $('#transaction-save-btn').attr('disabled', false)
            },
            success:function(resp){
                if(resp.status == 'success'){
                    setTimeout(function(){
                        uni_modal('RECEIPT', 'view_receipt.php?id=' + resp.transaction_id)
                    }, 800)
                }else{
                    alertBox.addClass('alert alert-danger')
                }
                alertBox.text(resp.msg)
                alertBox.hide()
                form.prepend(alertBox)
                alertBox.show('slow')
                $('#transaction-save-btn').attr('disabled', false)
            }
        })
    })

    $('#transaction-form input').keydown(function(e){
        if(e.which == 13){
            e.preventDefault()
            return false
        }
    })

    updateCustomerMeta()
    updateInventoryDisplay()
    calculate_total()
})

function getSelectedStoreId(){
    return $('#store_id').val() || '<?php echo (int) $default_store_id ?>'
}

function getAvailableStock(productId){
    var storeId = getSelectedStoreId()
    if(inventoryByStore[storeId] && typeof inventoryByStore[storeId][productId] !== 'undefined'){
        return parseFloat(inventoryByStore[storeId][productId]) || 0
    }
    return 0
}

function updateInventoryDisplay(){
    $('#plist tbody tr').each(function(){
        var pid = $(this).attr('data-id')
        var qty = getAvailableStock(pid)
        $(this).find('.qty').text(qty.toLocaleString('en-US', {maximumFractionDigits:2}))
        $(this).toggleClass('bg-danger bg-opacity-25', qty < 50)
    })
}

function validateCartQuantities(){
    $('#item-list tbody tr').each(function(){
        var maxStock = getAvailableStock($(this).attr('data-id'))
        $(this).attr('data-max-stock', maxStock)
        var input = $(this).find('[name="quantity[]"]')
        if(parseFloat(input.val() || 0) > maxStock){
            input.val(maxStock > 0 ? maxStock : 1)
        }
    })
    calculate_total()
}

function updateCustomerMeta(){
    var customerId = $('#customer_id').val()
    var points = customerId && customerPointsMap[customerId] ? parseFloat(customerPointsMap[customerId]) : 0
    $('#available_points').text(points.toLocaleString('en-US', {maximumFractionDigits:0}))
    var redeemed = parseFloat($('#points_redeemed_input').val() || 0)
    if(redeemed > points){
        $('#points_redeemed_input').val(points)
    }
}

function compute(row){
    row.find('[name="quantity[]"]').on('input keydown', function(){
        var qty = parseFloat($(this).val() || 0)
        var maxStock = parseFloat(row.attr('data-max-stock') || 0)
        if(qty > maxStock){
            qty = maxStock
            $(this).val(qty)
        }
        if(qty <= 0){
            qty = 1
            $(this).val(1)
        }
        var price = parseFloat(row.find('[name="price[]"]').val() || 0)
        var total = qty * price
        row.find('.total').text(total.toLocaleString('en-US', {style:'decimal', maximumFractionDigits:2}))
        calculate_total()
    })
    row.find('[name="quantity[]"]').on('focusout', function(){
        if(parseFloat($(this).val() || 0) <= 0){
            $(this).val('1').trigger('input')
        }
    })
    row.on('focusin', function(){
        $(this).addClass('bg-primary bg-opacity-25 selected-item')
        $('#remove-item').attr('disabled', false)
    })
    row.on('focusout', function(){
        if($('#remove-item').is(':focus') || $('#remove-item').is(':hover')){
            return false
        }
        $(this).removeClass('bg-primary bg-opacity-25 selected-item')
        $('#remove-item').attr('disabled', true)
    })
}

function calculate_total(){
    var subtotal = 0
    $('#item-list tr .total').each(function(){
        subtotal += parseFloat($(this).text().replace(/,/gi, '') || 0)
    })

    var customerId = $('#customer_id').val()
    var availablePoints = customerId && customerPointsMap[customerId] ? parseFloat(customerPointsMap[customerId]) : 0
    var pointsRedeemed = parseFloat($('#points_redeemed_input').val() || 0)
    if(pointsRedeemed > availablePoints){
        pointsRedeemed = availablePoints
        $('#points_redeemed_input').val(pointsRedeemed)
    }

    var maxRedeemablePoints = loyaltyPointValue > 0 ? Math.floor(subtotal / loyaltyPointValue) : 0
    if(pointsRedeemed > maxRedeemablePoints){
        pointsRedeemed = maxRedeemablePoints
        $('#points_redeemed_input').val(pointsRedeemed)
    }

    var discountAmount = pointsRedeemed * loyaltyPointValue
    var total = subtotal - discountAmount
    total = total > 0 ? total : 0
    var tax = subtotal * .12
    var pointsEarned = customerId ? Math.floor(total * loyaltyPointsRate) : 0

    $('[name="subtotal"]').val(subtotal.toFixed(2))
    $('[name="discount_amount"]').val(discountAmount.toFixed(2))
    $('[name="points_earned"]').val(pointsEarned)
    $('[name="total"]').val(total.toFixed(2))

    $('#subTotal').text(subtotal.toLocaleString('en-US', {style:'decimal', minimumFractionDigits:2, maximumFractionDigits:2}))
    $('#discount_amount').text(discountAmount.toLocaleString('en-US', {style:'decimal', minimumFractionDigits:2, maximumFractionDigits:2}))
    $('#tax').text(tax.toLocaleString('en-US', {style:'decimal', minimumFractionDigits:2, maximumFractionDigits:2}))
    $('#points_earned').text(pointsEarned.toLocaleString('en-US', {maximumFractionDigits:0}))
    $('#total').text(total.toLocaleString('en-US', {style:'decimal', minimumFractionDigits:2, maximumFractionDigits:2}))
}

function remove_item(){
    $('#item-list tr.selected-item').remove()
    calculate_total()
    $('#remove-item').attr('disabled', true)
}
</script>
