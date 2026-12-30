<?php
$counts = [
    'storages' => 0,
    'pending_bookings' => 0,
    'confirmed_bookings' => 0,
    'unread_inquiries' => 0,
    'read_inquiries' => 0,
];
$batchRes = $conn->batch([
    ['sql' => 'SELECT COUNT(*) AS cnt FROM storage_list WHERE status = 1'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM booking_list WHERE status = 0'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM booking_list WHERE status = 1'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM message_list WHERE status = 0'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM message_list WHERE status = 1'],
]);
if ($batchRes !== false) {
    $keys = array_keys($counts);
    foreach ($keys as $idx => $key) {
        $row = $batchRes[$idx]->fetch_assoc();
        $counts[$key] = (int)($row['cnt'] ?? 0);
    }
}
?>
<h1>Welcome to <?= e($_settings->info('name')) ?></h1>
<hr class="border-info">
<div class="row">
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-th-list"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Storage List</span>
                <span class="info-box-number text-right"><?= $counts['storages'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-secondary elevation-1"><i class="fas fa-book"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Pending Booking</span>
                <span class="info-box-number text-right"><?= $counts['pending_bookings'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-primary elevation-1"><i class="fas fa-book"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Confirmed Booking</span>
                <span class="info-box-number text-right"><?= $counts['confirmed_bookings'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-secondary elevation-1"><i class="fas fa-question-circle"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Unread Inquiries</span>
                <span class="info-box-number text-right"><?= $counts['unread_inquiries'] ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-gradient-primary elevation-1"><i class="fas fa-question-circle"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Read Inquiries</span>
                <span class="info-box-number text-right"><?= $counts['read_inquiries'] ?></span>
            </div>
        </div>
    </div>
</div>
