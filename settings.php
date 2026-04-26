<?php
if(!has_permission('settings.manage')){
    exit('<div class="alert alert-danger">You are not authorized to manage settings.</div>');
}

$settings = get_system_settings($conn);
?>
<div class="card rounded-0 shadow">
    <div class="card-header">
        <h3 class="card-title mb-0">Printing & Urdu Settings</h3>
    </div>
    <div class="card-body">
        <form id="settings-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="shop_name" class="form-label">Shop Name</label>
                    <input type="text" class="form-control rounded-0" id="shop_name" name="shop_name" value="<?php echo htmlspecialchars(isset($settings['shop_name']) ? $settings['shop_name'] : 'Shop Management System', ENT_QUOTES) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="default_printer_type" class="form-label">Printer Type</label>
                    <select class="form-select rounded-0" id="default_printer_type" name="default_printer_type">
                        <option value="browser" <?php echo (isset($settings['default_printer_type']) && $settings['default_printer_type'] === 'browser') ? 'selected' : '' ?>>Browser Print</option>
                        <option value="thermal" <?php echo (isset($settings['default_printer_type']) && $settings['default_printer_type'] === 'thermal') ? 'selected' : '' ?>>Thermal (Image Mode)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="receipt_footer" class="form-label">Receipt Footer</label>
                    <input type="text" class="form-control rounded-0" id="receipt_footer" name="receipt_footer" value="<?php echo htmlspecialchars(isset($settings['receipt_footer']) ? $settings['receipt_footer'] : 'Thank you', ENT_QUOTES) ?>">
                </div>
                <div class="col-md-6">
                    <label for="receipt_footer_urdu" class="form-label">Receipt Footer (Urdu)</label>
                    <input type="text" class="form-control rounded-0 urdu-font rtl-text" id="receipt_footer_urdu" name="receipt_footer_urdu" value="<?php echo htmlspecialchars(isset($settings['receipt_footer_urdu']) ? $settings['receipt_footer_urdu'] : 'شکریہ', ENT_QUOTES) ?>">
                </div>
                <div class="col-md-4">
                    <label for="thermal_paper_width" class="form-label">Thermal Paper Width (mm)</label>
                    <input type="number" class="form-control rounded-0" id="thermal_paper_width" name="thermal_paper_width" value="<?php echo htmlspecialchars(isset($settings['thermal_paper_width']) ? $settings['thermal_paper_width'] : '80', ENT_QUOTES) ?>" min="58" max="80">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="enable_urdu_font" name="enable_urdu_font" <?php echo setting_enabled($conn, 'enable_urdu_font') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="enable_urdu_font">
                            Enable Urdu Font
                        </label>
                    </div>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="allow_urdu_ui_toggle" name="allow_urdu_ui_toggle" <?php echo setting_enabled($conn, 'allow_urdu_ui_toggle', true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="allow_urdu_ui_toggle">
                            Allow English / Urdu UI Toggle
                        </label>
                    </div>
                </div>
                <div class="col-12">
                    <div class="alert alert-light border rounded-0 mb-0">
                        <div><b>Font path:</b> <code>assets/fonts/</code> with fallback to <code>Noto Nastaliq Urdu</code>.</div>
                        <div><b>Print mode:</b> Thermal mode uses image-based browser printing so Urdu text renders reliably on 80mm printers.</div>
                    </div>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button class="btn btn-primary rounded-0" type="submit">Save Settings</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    $(function(){
        $('#settings-form').submit(function(e){
            e.preventDefault()
            var _this = $(this)
            $.ajax({
                url:'./Actions.php?a=save_settings',
                method:'POST',
                data:_this.serialize(),
                dataType:'json',
                error:err=>{
                    console.log(err)
                    alert('An error occurred while saving settings.')
                },
                success:function(resp){
                    if(resp.status === 'success'){
                        location.reload()
                    }else{
                        alert(resp.msg || 'Unable to save settings.')
                    }
                }
            })
        })
    })
</script>
