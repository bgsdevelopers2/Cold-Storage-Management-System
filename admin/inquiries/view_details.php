<?php 
require_once __DIR__ . '/../../config.php';
require_staff_auth(false);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg = $id > 0 ? $conn->fetchOne('SELECT * FROM message_list WHERE id = ?', [$id]) : null;
if ($msg && (int)$msg['status'] !== 1) {
    $conn->query('UPDATE message_list SET status = 1 WHERE id = ?', [$id]);
}
?>
<style>
    #uni_modal .modal-footer{
        display:none !important;
    }
</style>
<div class="container-fluid">
    <?php if (!$msg): ?>
        <div class="alert alert-warning">Inquiry not found.</div>
    <?php else: ?>
    <div class="row">
        <div class="col-md-12">
            <dl>
                <dt class="text-primary">Inquirer</dt>
                <dd class="pl-4"><?= e($msg['fullname']) ?></dd>
                <dt class="text-primary">Email</dt>
                <dd class="pl-4"><?= e($msg['email']) ?></dd>
                <dt class="text-primary">Contact #</dt>
                <dd class="pl-4"><?= e($msg['contact']) ?></dd>
                <dt class="text-primary">Message</dt>
                <dd class="pl-4"><?= nl2br(e($msg['message'])) ?></dd>
            </dl>
        </div>
    </div>
    <?php endif; ?>
    <div class="row">
        <div class="col-12 text-right">
            <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
        </div>
    </div>
</div>
