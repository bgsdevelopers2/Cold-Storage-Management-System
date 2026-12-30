<?php
require_once __DIR__ . '/../../config.php';
require_staff_auth(false);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$booking = $id > 0 ? $conn->fetchOne('SELECT id, status FROM booking_list WHERE id = ?', [$id]) : null;
$remarks = '';
if ($booking) {
    $remarkRow = $conn->fetchOne("SELECT meta_value FROM booking_details WHERE booking_id = ? AND meta_field = 'remarks' LIMIT 1", [$id]);
    $remarks = $remarkRow['meta_value'] ?? '';
}
?>
<div class="container-fluid">
    <form action="" id="update_status_form">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
            <label for="status" class="control-label text-navy">Status</label>
            <select name="status" id="status" class="form-control form-control-border" required>
                <option value="0" <?= $booking && (int)$booking['status'] === 0 ? 'selected' : '' ?>>Pending</option>
                <option value="1" <?= $booking && (int)$booking['status'] === 1 ? 'selected' : '' ?>>Confirmed</option>
                <option value="2" <?= $booking && (int)$booking['status'] === 2 ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="form-group">
            <label for="remarks" class="control-label text-navy">Remarks</label>
            <textarea name="remarks" id="remarks" rows="3" class="form-control form-control-sm rounded-0" style="resize:none" placeholder="Write your remarks here."><?= e($remarks) ?></textarea>
        </div>
    </form>
</div>
<script>
    $(function(){
        $('#update_status_form').submit(function(e){
            e.preventDefault();
            var _this = $(this);
            start_loader();
            $('.pop-msg').remove();
            var el = $('<div>').addClass("pop-msg alert").hide();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=update_status",
                method: "POST",
                data: _this.serialize(),
                dataType: "json",
                error: function(err){
                    console.log(err);
                    alert_toast("An error occurred while saving the data.", "error");
                    end_loader();
                },
                success: function(resp){
                    if(resp && resp.status === 'success'){
                        location.reload();
                    }else if(resp && resp.msg){
                        el.addClass("alert-danger").text(resp.msg);
                        _this.prepend(el);
                    }else{
                        el.addClass("alert-danger").text("An error occurred due to an unknown reason.");
                        _this.prepend(el);
                    }
                    el.show('slow');
                    end_loader();
                }
            });
        });
    });
</script>
