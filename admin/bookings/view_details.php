<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$booking = $id > 0 ? $conn->fetchOne(
    'SELECT b.*, s.name AS storage, s.description AS storage_description, s.thumbnail_path FROM booking_list b INNER JOIN storage_list s ON b.storage_id = s.id WHERE b.id = ?',
    [$id]
) : null;
$meta = [];
if ($booking) {
    $metaRows = $conn->fetchAll('SELECT meta_field, meta_value FROM booking_details WHERE booking_id = ?', [$id]);
    foreach ($metaRows as $mr) {
        $meta[$mr['meta_field']] = $mr['meta_value'];
    }
}
?>
<div class="content py-3">
    <div class="card card-outline card-dark rounded-0">
        <div class="card-header rounded-0">
            <h5 class="card-title text-primary">Booking Details<?= $booking ? ' of ' . e($booking['book_code']) : '' ?></h5>
        </div>
        <div class="card-body">
            <?php if (!$booking): ?>
                <div class="alert alert-warning">Booking record not found.</div>
                <a class="btn btn-light border btn-flat btn-sm" href="./?page=bookings"><i class="fa fa-angle-left"></i> Back to List</a>
            <?php else: ?>
            <div class="container-fluid">
                <div id="outprint">
                    <style>
                        #thumb-img-storage{
                            width:50vw;
                            height:40vh;
                            object-fit:scale-down;
                            object-position:center center;
                        }
                    </style>
                    <div class="text-info">Booking Code</div>
                    <h4 class=""><b><?= e($booking['book_code']) ?></b></h4>
                    <hr>
                    <fieldset>
                        <legend class="text-info">Client's Information</legend>
                        <div class="row">
                            <div class="col-md-6">
                                <dl>
                                    <dt class="text-muted">Full Name</dt>
                                    <dd class='pl-4 fs-4 fw-bold'><?= e($booking['client_name']) ?></dd>
                                    <dt class="text-muted">Gender</dt>
                                    <dd class='pl-4 fs-4 fw-bold'><?= e($meta['gender'] ?? '') ?></dd>
                                    <dt class="text-muted">Birthday</dt>
                                    <dd class='pl-4 fs-4 fw-bold'><?= !empty($meta['dob']) ? e(date('M d, Y', strtotime($meta['dob']))) : 'N/A' ?></dd>
                                </dl>
                            </div>
                            <div class="col-md-6">
                                <dl>
                                    <dt class="text-muted">Contact #</dt>
                                    <dd class='pl-4 fs-4 fw-bold'><?= e($meta['contact'] ?? '') ?></dd>
                                    <dt class="text-muted">Email</dt>
                                    <dd class='pl-4 fs-4 fw-bold'><?= e($meta['email'] ?? '') ?></dd>
                                    <dt class="text-muted">Address</dt>
                                    <dd class='pl-4 fs-4 fw-bold'><?= e($meta['address'] ?? '') ?></dd>
                                </dl>
                            </div>
                        </div>
                    </fieldset>
                    <hr>
                    <fieldset>
                        <legend class="text-info">Booking Information</legend>
                        <hr>
                        <table class="table table-bordered">
                            <colgroup>
                                <col width="30%">
                                <col width="70%">
                            </colgroup>
                            <tbody>
                                <tr>
                                    <th colspan="2" class="text-center"><b>Cold Storage</b></th>
                                </tr>
                                <tr>
                                    <th colspan="2" class="text-center">
                                        <img src="<?= e(validate_image($booking['thumbnail_path'] ?? '')) ?>" alt="Thumbnail" class="img-fluid bg-gradient-black" id="thumb-img-storage">
                                    </th>
                                </tr>
                                <tr>
                                    <th>Name</th>
                                    <td><?= e($booking['storage']) ?></td>
                                </tr>
                                <tr>
                                    <th>Commodity Type</th>
                                    <td><?= e($meta['type'] ?? 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <th>Description</th>
                                    <td><?= sanitize_rich_html((string)($booking['storage_description'] ?? '')) ?></td>
                                </tr>
                                <tr>
                                    <th>Cost (per day)</th>
                                    <td class="text-right"><?= isset($meta['cost']) ? number_format((float)$meta['cost'], 2) : '' ?></td>
                                </tr>
                                <tr>
                                    <th colspan="2" class="text-center"><b>Schedule</b></th>
                                </tr>
                                <tr>
                                    <th>Date From</th>
                                    <td class="text-right"><?= e(date('M d, Y', strtotime($booking['date_from']))) ?></td>
                                </tr>
                                <tr>
                                    <th>Date To</th>
                                    <td class="text-right"><?= e(date('M d, Y', strtotime($booking['date_to']))) ?></td>
                                </tr>
                                <tr>
                                    <th>Days</th>
                                    <td class="text-right"><?= isset($meta['storing_days']) ? number_format((int)$meta['storing_days']) : '' ?></td>
                                </tr>
                                <?php if (!empty($meta['other_info'])): ?>
                                <tr>
                                    <th>Other Information</th>
                                    <td><?= nl2br(e($meta['other_info'])) ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <th colspan="2" class="text-center"><b>Payable Amount</b></th>
                                </tr>
                                <tr>
                                    <th colspan="2" class="text-center"><b><?= number_format((float)$booking['amount'], 2) ?></b></th>
                                </tr>
                            </tbody>
                        </table>
                    </fieldset>
                    <hr>
                    <div class="text-muted">Status</div>
                    <div class="pl-4 mb-2">
                        <?php
                            switch ((int)$booking['status']) {
                                case 1:
                                    echo "<span class='badge badge-primary badge-pill'>Confirmed</span>";
                                    break;
                                case 2:
                                    echo "<span class='badge badge-danger badge-pill'>Cancelled</span>";
                                    break;
                                default:
                                    echo "<span class='badge badge-secondary badge-pill'>Pending</span>";
                                    break;
                            }
                        ?>
                    </div>
                    <?php if (!empty($meta['remarks'])): ?>
                    <div class="text-muted">Remarks</div>
                    <p class="pl-4"><?= nl2br(e($meta['remarks'])) ?></p>
                    <?php endif; ?>
                </div>
                <div class="rounded-0 text-center">
                    <button class="btn btn-sm btn-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button>
                    <button class="btn btn-sm btn-primary btn-flat" type="button" id="update_status"><i class="fa fa-edit"></i> Update Status</button>
                    <a class="btn btn-light border btn-flat btn-sm" href="./?page=bookings"><i class="fa fa-angle-left"></i> Back to List</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($booking): ?>
<script>
    $(function(){
        $('#update_status').click(function(){
            uni_modal("Update <b><?= e($booking['book_code']) ?>'s</b> Status", "bookings/update_status.php?id=<?= (int)$booking['id'] ?>", "mid-large");
        });
        $('#print').click(function(){
            var _h = $("head").clone();
            var _p = $('#outprint').clone();
            var el = $("<div>");
            start_loader();
            $('script').each(function(){
                if($(this).attr('src') && _h.find('script[src="'+$(this).attr('src')+'"]').length <= 0){
                    _h.append($(this).clone());
                }
            });
            _h.find('title').text("Booking Details - Print View");
            _p.prepend("<hr class='border-navy'>");
            _p.prepend("<div class='mx-5 py-4'><h1 class='text-center'>Booking Details</h1><h5 class='text-center'><?= e($booking['book_code']) ?></h5></div>");
            _p.prepend("<img src='<?= e(validate_image($_settings->info('logo'))) ?>' id='print-logo' />");
            el.append(_h).append(_p);

            var nw = window.open("", "_blank", "height=800,width=1200,left=200");
            nw.document.write(el.html());
            nw.document.close();
            setTimeout(function(){
                nw.print();
                setTimeout(function(){
                    nw.close();
                    end_loader();
                }, 300);
            }, 300);
        });
    });
</script>
<?php endif; ?>
