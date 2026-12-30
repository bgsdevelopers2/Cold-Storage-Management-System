<?php
require_once __DIR__ . '/../../config.php';
require_admin_role(false);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$storage = $id > 0 ? $conn->fetchOne('SELECT * FROM storage_list WHERE id = ?', [$id]) : null;
?>
<style>
    #uni_modal .modal-footer{
        display:none !important;
    }
    #thumb-path{
        width:100%;
        height:40vh;
        object-fit:scale-down;
        object-position:center center;
    }
</style>
<div class="container-fluid">
    <?php if (!$storage): ?>
        <div class="alert alert-warning">Storage unit not found.</div>
    <?php else: ?>
    <dl>
        <dt class="text-muted"></dt>
        <dd class="text-center">
            <img src="<?= e(validate_image($storage['thumbnail_path'] ?? '')) ?>" alt="Thumbnail Path" class="img-thumbnail bg-gradient-black" id="thumb-path">
        </dd>
        <dt class="text-muted">Name</dt>
        <dd class='pl-4 fs-4 fw-bold'><?= e($storage['name']) ?></dd>
        <dt class="text-muted">Cost <i class="fa fa-tags"></i></dt>
        <dd class='pl-4 fs-4 fw-bold'><?= number_format((float)$storage['cost'], 2) ?></dd>
        <dt class="text-muted">Description</dt>
        <dd class='pl-4'>
            <div class="small"><?= sanitize_rich_html((string)$storage['description']) ?></div>
        </dd>
        <dt class="text-muted">Status</dt>
        <dd class='pl-4'>
            <?php
            if ((int)$storage['status'] === 1) {
                echo "<span class='badge badge-success badge-pill'>Available</span>";
            } else {
                echo "<span class='badge badge-warning badge-pill'>Unavailable</span>";
            }
            ?>
        </dd>
    </dl>
    <?php endif; ?>
    <div class="col-12 text-right">
        <button class="btn btn-flat btn-sm btn-dark" type="button" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
    </div>
</div>
