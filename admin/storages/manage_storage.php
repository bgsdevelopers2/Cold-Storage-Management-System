<?php
require_once __DIR__ . '/../../config.php';
require_admin_role(false);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$storage = $id > 0 ? $conn->fetchOne('SELECT * FROM storage_list WHERE id = ?', [$id]) : null;
?>
<style>
    #cimg{
        object-fit:scale-down;
        object-position:center center;
        height:200px;
        width:200px;
    }
</style>
<div class="container-fluid">
    <form action="" id="storage-form">
        <input type="hidden" name="id" value="<?= $storage ? (int)$storage['id'] : '' ?>">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
            <label for="name" class="control-label">Name</label>
            <input type="text" name="name" id="name" class="form-control form-control-border" placeholder="Storage Name" value="<?= e($storage['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="cost" class="control-label">Cost <small>(a day)</small></label>
            <input type="number" step="0.01" min="0" name="cost" id="cost" class="form-control form-control-border text-right" placeholder="Storage Cost" value="<?= e($storage['cost'] ?? '0') ?>" required>
        </div>
        <div class="form-group">
            <label for="description" class="control-label">Description</label>
            <textarea rows="3" name="description" id="description" class="form-control form-control-border summernote" placeholder="Write the storage description here." required><?= e($storage['description'] ?? '') ?></textarea>
        </div>
        <div class="row">
            <div class="form-group col-md-6">
                <label for="img" class="control-label text-muted">Choose Image</label>
                <input type="file" id="img" name="img" class="form-control form-control-border" accept="image/png,image/jpeg" onchange="displayImg(this,$(this))">
            </div>
        </div>
        <div class="row">
            <div class="form-group col-md-6">
                <center>
                    <img src="<?= e(validate_image($storage['thumbnail_path'] ?? '')) ?>" alt="Cold Storage Image" id="cimg" class="bg-gradient-dark">
                </center>
            </div>
        </div>
        <div class="form-group">
            <label for="status" class="control-label">Status</label>
            <select name="status" id="status" class="form-control form-control-border" required>
                <option value="1" <?= isset($storage['status']) && (int)$storage['status'] === 1 ? 'selected' : '' ?>>Available</option>
                <option value="0" <?= isset($storage['status']) && (int)$storage['status'] === 0 ? 'selected' : '' ?>>Unavailable</option>
            </select>
        </div>
    </form>
</div>
<script>
    function displayImg(input, _this) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
                $('#cimg').attr('src', e.target.result);
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            $('#cimg').attr('src', <?= json_encode(validate_image($storage['thumbnail_path'] ?? '')) ?>);
        }
    }
    $(function(){
        $('#uni_modal #storage-form').submit(function(e){
            e.preventDefault();
            var _this = $(this);
            $('.pop-msg').remove();
            var el = $('<div>').addClass("pop-msg alert").hide();
            start_loader();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=save_storage",
                data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                dataType: 'json',
                error: function(err){
                    console.log(err);
                    alert_toast("An error occurred.", 'error');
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
                    $('html,body,.modal').animate({scrollTop:0}, 'fast');
                    end_loader();
                }
            });
        });
    });
</script>
