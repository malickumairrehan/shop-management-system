<?php $show_urdu_names = setting_enabled($conn, 'enable_urdu_font'); ?>
<section class="page-section">
    <div class="page-hero">
        <h2>Product Management</h2>
        <p>Maintain product codes, pricing, restock alerts, and bilingual catalog details from one clean workspace.</p>
    </div>

    <div class="surface-panel">
        <div class="surface-panel-header">
            <div>
                <h3 class="mb-1">Product Catalog</h3>
                <p class="text-muted mb-0">Responsive table layout with quick actions for viewing, editing, and deletion.</p>
            </div>
            <div class="page-toolbar-actions">
                <button class="btn btn-dark" type="button" id="create_new">Add New Product</button>
            </div>
        </div>
        <div class="surface-panel-body">
            <div class="table-shell table-responsive-stack">
                <table class="table table-hover table-striped" id="product-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Code</th>
                            <th>Category</th>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Alert</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT p.*,c.name as cname FROM `product_list` p inner join `category_list` c on p.category_id = c.category_id where p.delete_flag = 0 order by `name` asc";
                        $qry = $conn->query($sql);
                        $i = 1;
                        while($row = $qry->fetch_assoc()):
                        ?>
                        <tr>
                            <td data-label="#" class="text-center"><?php echo $i++; ?></td>
                            <td data-label="Code"><?php echo $row['product_code'] ?></td>
                            <td data-label="Category"><?php echo $row['cname'] ?></td>
                            <td data-label="Product">
                                <div class="product-name-stack">
                                    <div class="fs-6 fw-bold truncate-1" title="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>"><?php echo htmlspecialchars($row['name']) ?></div>
                                    <?php if($show_urdu_names && !empty(trim((string) $row['name_urdu']))): ?>
                                    <div class="fs-6 product-name-urdu truncate-1" title="<?php echo htmlspecialchars($row['name_urdu'], ENT_QUOTES) ?>"><?php echo htmlspecialchars($row['name_urdu']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="fs-6 fw-light truncate-3" title="<?php echo htmlspecialchars($row['description'], ENT_QUOTES) ?>"><?php echo $row['description'] ?></div>
                            </td>
                            <td data-label="Price" class="text-end"><?php echo number_format($row['price']) ?></td>
                            <td data-label="Alert" class="text-end"><?php echo number_format($row['alert_restock']) ?></td>
                            <td data-label="Status" class="text-center">
                                <?php if($row['status'] == 1): ?>
                                <span class="badge rounded-pill bg-success">Active</span>
                                <?php else: ?>
                                <span class="badge rounded-pill bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Action" class="text-center">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Action</button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item view_data" data-id="<?php echo $row['product_id'] ?>" href="javascript:void(0)">View Details</a></li>
                                        <li><a class="dropdown-item edit_data" data-id="<?php echo $row['product_id'] ?>" href="javascript:void(0)">Edit</a></li>
                                        <li><a class="dropdown-item delete_data" data-id="<?php echo $row['product_id'] ?>" data-name="<?php echo htmlspecialchars($row['product_code']." - ".$row['name'], ENT_QUOTES) ?>" href="javascript:void(0)">Delete</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<script>
$(function(){
    $('#create_new').click(function(){
        uni_modal('Add New Product', 'manage_product.php', 'mid-large')
    })
    $('.edit_data').click(function(){
        uni_modal('Edit Product Details', 'manage_product.php?id=' + $(this).attr('data-id'), 'mid-large')
    })
    $('.view_data').click(function(){
        uni_modal('Product Details', 'view_product.php?id=' + $(this).attr('data-id'), '')
    })
    $('.delete_data').click(function(){
        _conf('Are you sure to delete <b>' + $(this).attr('data-name') + '</b> from Product List?', 'delete_data', [$(this).attr('data-id')])
    })
    $('#product-table').dataTable({
        columnDefs: [
            { orderable: false, targets: 7 }
        ]
    })
})
function delete_data($id){
    $('#confirm_modal button').attr('disabled', true)
    $.ajax({
        url:'./Actions.php?a=delete_product',
        method:'POST',
        data:{id:$id},
        dataType:'JSON',
        error:err=>{
            console.log(err)
            alert('An error occurred.')
            $('#confirm_modal button').attr('disabled', false)
        },
        success:function(resp){
            if(resp.status == 'success'){
                location.reload()
            }else{
                alert('An error occurred.')
                $('#confirm_modal button').attr('disabled', false)
            }
        }
    })
}
</script>
