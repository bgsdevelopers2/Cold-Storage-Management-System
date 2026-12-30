<?php
$preselectStorageId = isset($_GET['storage_id']) ? (int)$_GET['storage_id'] : 0;
$trackCode = trim((string)($_GET['track_code'] ?? ''));
$trackedBooking = null;
$trackedMeta = [];
if ($trackCode !== '') {
    $trackedBooking = $conn->fetchOne(
        'SELECT b.*, s.name AS storage_name FROM booking_list b INNER JOIN storage_list s ON b.storage_id = s.id WHERE UPPER(b.book_code) = UPPER(?) LIMIT 1',
        [$trackCode]
    );
    if ($trackedBooking) {
        $metaRows = $conn->fetchAll('SELECT meta_field, meta_value FROM booking_details WHERE booking_id = ?', [(int)$trackedBooking['id']]);
        foreach ($metaRows as $mr) {
            $trackedMeta[$mr['meta_field']] = $mr['meta_value'];
        }
    }
}
?>
<div class="content py-3">
    <div class="container-fluid">
        <h3 class="text-center"><b>Cold Storage Booking</b></h3>
        <hr class="bg-navy">
        <?php if ($_settings->chk_flashdata('pop_msg')): ?>
            <div class="alert alert-success">
                <i class="fa fa-check mr-2"></i> <?= $_settings->flashdata('pop_msg') ?>
            </div>
            <script>
                $(function(){
                    $('html, body').animate({scrollTop:0})
                })
            </script>
        <?php endif; ?>

        <!-- Track Booking Status Card -->
        <div class="card card-outline card-primary rounded-0 shadow mb-4">
            <div class="card-header">
                <h5 class="card-title"><i class="fa fa-search mr-1"></i> Track Your Booking Status</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="./" class="form-inline">
                    <input type="hidden" name="page" value="booking">
                    <div class="input-group input-group-sm w-100" style="max-width:480px;">
                        <input type="text" name="track_code" class="form-control form-control-border" placeholder="Enter Booking Code (e.g. GMA-2027010001)" value="<?= e($trackCode) ?>" required>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary btn-flat"><i class="fa fa-search"></i> Check Status</button>
                        </div>
                    </div>
                </form>
                <?php if ($trackCode !== ''): ?>
                    <hr>
                    <?php if ($trackedBooking): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Booking Code:</strong> <?= e($trackedBooking['book_code']) ?></p>
                                <p class="mb-1"><strong>Client:</strong> <?= e($trackedBooking['client_name']) ?></p>
                                <p class="mb-1"><strong>Storage Unit:</strong> <?= e($trackedBooking['storage_name']) ?> (<?= e($trackedMeta['type'] ?? 'N/A') ?>)</p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Schedule:</strong> <?= e(date('M d, Y', strtotime($trackedBooking['date_from']))) ?> &ndash; <?= e(date('M d, Y', strtotime($trackedBooking['date_to']))) ?></p>
                                <p class="mb-1"><strong>Payable Amount:</strong> <?= number_format((float)$trackedBooking['amount'], 2) ?></p>
                                <p class="mb-1"><strong>Status:</strong>
                                    <?php
                                    $st = (int)$trackedBooking['status'];
                                    if ($st === 1) {
                                        echo '<span class="badge badge-primary badge-pill">Confirmed</span>';
                                    } elseif ($st === 2) {
                                        echo '<span class="badge badge-danger badge-pill">Cancelled</span>';
                                    } else {
                                        echo '<span class="badge badge-secondary badge-pill">Pending</span>';
                                    }
                                    ?>
                                </p>
                                <?php if (!empty($trackedMeta['remarks'])): ?>
                                    <p class="mb-0"><strong>Remarks:</strong> <?= e($trackedMeta['remarks']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">No booking found for code <b><?= e($trackCode) ?></b>.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card card-outline card-info rounded-0 shadow">
            <div class="card-header">
                <h5 class="card-title">Application Form</h5>
            </div>
            <div class="card-body rounded-0">
                <div class="container-fluid">
                    <form action="" id="booking-form">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <fieldset>
                            <legend class="text-info">Client's Information</legend>
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <input type="text" id="firstname" name="firstname" autofocus class="form-control form-control-sm form-control-border" placeholder="Firstname" required>
                                    <small class="text-muted px-4">First Name</small>
                                </div>
                                <div class="form-group col-md-4">
                                    <input type="text" id="middlename" name="middlename" class="form-control form-control-sm form-control-border" placeholder="(optional)">
                                    <small class="text-muted px-4">Middle Name</small>
                                </div>
                                <div class="form-group col-md-4">
                                    <input type="text" id="lastname" name="lastname" class="form-control form-control-sm form-control-border" placeholder="Last Name" required>
                                    <small class="text-muted px-4">Last Name</small>
                                </div>
                            </div>
                            <div class="row align-items-center">
                                <div class="col-md-4 form-group">
                                    <div class="row">
                                        <div class="form-group col-md-12">
                                            <small class="text-muted">Gender</small>
                                        </div>
                                        <div class="form-group col-auto">
                                            <div class="custom-control custom-radio">
                                                <input class="custom-control-input" type="radio" id="genderMale" name="gender" value="Male" required checked>
                                                <label for="genderMale" class="custom-control-label">Male</label>
                                            </div>
                                        </div>
                                        <div class="form-group col-auto">
                                            <div class="custom-control custom-radio">
                                                <input class="custom-control-input" type="radio" id="genderFemale" name="gender" value="Female">
                                                <label for="genderFemale" class="custom-control-label">Female</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 form-group">
                                    <input type="date" id="dob" name="dob" class="form-control form-control-sm form-control-border" required>
                                    <small class="text-muted px-4">Date of Birth</small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <input type="text" id="contact" name="contact" class="form-control form-control-sm form-control-border" placeholder="Contact" required>
                                    <small class="text-muted px-4">Contact #</small>
                                </div>
                                <div class="form-group col-md-4">
                                    <input type="email" id="email" name="email" class="form-control form-control-sm form-control-border" placeholder="Email" required>
                                    <small class="text-muted px-4">Email</small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-12">
                                    <small class="text-muted">Address</small>
                                    <textarea name="address" id="address" rows="3" style="resize:none" class="form-control form-control-sm rounded-0" placeholder="Street, City, State, Postal Code" required></textarea>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend class="text-info">Booking Information</legend>
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <small class="text-muted px-4">Cold Storage</small>
                                    <select name="storage_id" id="storage_id" class="form-control form-control-border select2" data-placeholder="Please Select Storage Here" required>
                                        <option value="" disabled <?= $preselectStorageId <= 0 ? 'selected' : '' ?>></option>
                                        <?php 
                                        $storage_arr = [];
                                        $storage = $conn->query('SELECT id, name, cost, description FROM storage_list WHERE status = 1 ORDER BY name ASC, id ASC');
                                        if ($storage):
                                            while ($row = $storage->fetch_assoc()):
                                                $row['description'] = sanitize_rich_html((string)$row['description']);
                                                $storage_arr[$row['id']] = $row;
                                        ?>
                                        <option value="<?= (int)$row['id'] ?>" <?= $preselectStorageId === (int)$row['id'] ? 'selected' : '' ?>><?= e($row['name']) ?></option>
                                        <?php
                                            endwhile;
                                        endif;
                                        ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-4">
                                    <small class="text-muted px-4">Commodity Type</small>
                                    <select name="type" id="type" class="form-control form-control-border select2" data-placeholder="Please Select Type Here" required>
                                        <option value="" disabled selected></option>
                                        <option>Fruits</option>
                                        <option>Grains</option>
                                        <option>Pulses</option>
                                        <option>Vegetables</option>
                                        <option>Dairy</option>
                                        <option>Frozen Goods</option>
                                        <option>Others</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <input type="date" id="date_from" name="date_from" class="form-control form-control-sm form-control-border" required>
                                    <small class="text-muted px-4">Date From</small>
                                </div>
                                <div class="form-group col-md-4">
                                    <input type="date" id="date_to" name="date_to" class="form-control form-control-sm form-control-border" required>
                                    <small class="text-muted px-4">Date To</small>
                                </div>
                            </div>
                            <hr class="">
                            <table class="table table-bordered" id="other-info">
                                <colgroup>
                                    <col width="30%">
                                    <col width="70%">
                                </colgroup>
                                <tbody>
                                    <tr>
                                        <th>Cold Storage Description</th>
                                        <td id="storage-description">-----</td>
                                    </tr>
                                    <tr>
                                        <th>Cold Storage Cost <small>(per day)</small><input type="hidden" name="cost"></th>
                                        <td id="storage-cost" class="text-right">--</td>
                                    </tr>
                                    <tr>
                                        <th>Days of Storing <input type="hidden" name="storing_days"></th>
                                        <td id="storage-days" class="text-right">--</td>
                                    </tr>
                                    <tr>
                                        <th>Total Payable Amount <input type="hidden" name="amount"></th>
                                        <td id="storage-amount" class="text-right">----</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="row">
                                <div class="form-group col-md-12">
                                    <small class="text-muted">Other Information</small>
                                    <textarea name="other_info" id="other_info" rows="3" style="resize:none" class="form-control form-control-sm rounded-0" placeholder="Write any additional storage requirements here."></textarea>
                                </div>
                            </div>
                        </fieldset>
                        <hr class="bg-navy">
                        <center>
                            <button type="submit" class="btn btn-sm bg-primary btn-flat mx-2 col-3">Submit Booking</button>
                            <a class="btn btn-sm btn-light border btn-flat mx-2 col-3" href="./">Cancel</a>
                        </center>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var storage = <?= json_encode($storage_arr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    function calc_amount(){
        var days = parseInt($('input[name="storing_days"]').val(), 10) || 0;
        var cost = parseFloat($('input[name="cost"]').val()) || 0;
        var amount = 0;
        if(days > 0 && cost > 0){
            amount = cost * days;
        }
        $('#storage-amount').text(amount.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
        $('input[name="amount"]').val(amount.toFixed(2));
    }
    function submit_booking(){
        var _this = $("#booking-form");
        $('.pop-msg').remove();
        var el = $('<div>').addClass("pop-msg alert").hide();
        start_loader();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=save_booking",
            data: new FormData($("#booking-form")[0]),
            cache: false,
            contentType: false,
            processData: false,
            method: 'POST',
            dataType: 'json',
            error: function(err){
                console.log(err);
                alert_toast("An error occurred while submitting the booking.", 'error');
                end_loader();
            },
            success: function(resp){
                if(resp.status === 'success'){
                    location.reload();
                }else if(resp && resp.msg){
                    el.addClass("alert-danger").text(resp.msg);
                    _this.prepend(el);
                }else{
                    el.addClass("alert-danger").text("An error occurred due to an unknown reason.");
                    _this.prepend(el);
                }
                el.show('slow');
                $('html, body').animate({scrollTop:0}, 'fast');
                end_loader();
            }
        });
    }
    $(function(){
        $('.select2').each(function(){
            var _this = $(this);
            _this.select2({
                placeholder: _this.attr('data-placeholder') || 'Please Select Here',
                width: '100%'
            });
        });
        $('#storage_id').change(function(){
            var sid = $(this).val();
            if(sid && storage[sid]){
                var data = storage[sid];
                $('#storage-description').html(data.description);
                $('#storage-cost').text(parseFloat(data.cost).toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
                $('input[name="cost"]').val(data.cost);
            }
            calc_amount();
        });
        if($('#storage_id').val()){
            $('#storage_id').trigger('change');
        }
        $('#date_from,#date_to').change(function(){
            var date_from = $('#date_from').val();
            var date_to = $('#date_to').val();
            var days = 0;
            if(date_from !== '' && date_to !== ''){
                var d1 = new Date(date_from + 'T00:00:00');
                var d2 = new Date(date_to + 'T00:00:00');
                var diff = d2.getTime() - d1.getTime();
                days = Math.floor(diff / (1000 * 3600 * 24));
                if(days < 0) days = 0;
            }
            $('input[name="storing_days"]').val(days);
            $('#storage-days').text(days.toLocaleString('en-US'));
            calc_amount();
        });
        $('#booking-form').submit(function(e){
            e.preventDefault();
            var days = parseInt($('input[name="storing_days"]').val(), 10) || 0;
            if(days <= 0){
                alert_toast("Date To must be after Date From.", "warning");
                return;
            }
            _conf("Please make sure that you have reviewed the form before you continue to submit the booking.", "submit_booking", []);
        });
    });
</script>
