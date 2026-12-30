<?php
require_once __DIR__ . '/../config.php';

class Master extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct()
    {
        parent::__destruct();
    }

    public function save_storage(): string
    {
        require_admin_role(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $name = trim((string)($_POST['name'] ?? ''));
        $costRaw = trim((string)($_POST['cost'] ?? ''));
        $description = sanitize_rich_html((string)($_POST['description'] ?? ''));
        $status = isset($_POST['status']) && in_array((int)$_POST['status'], [0, 1], true) ? (int)$_POST['status'] : 1;

        if ($name === '' || !is_numeric($costRaw) || (float)$costRaw < 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Valid storage name and non-negative cost are required.']);
        }
        $cost = round((float)$costRaw, 2);

        if ($id > 0) {
            $dup = $this->conn->fetchOne('SELECT id FROM storage_list WHERE LOWER(name) = LOWER(?) AND id != ?', [$name, $id]);
        } else {
            $dup = $this->conn->fetchOne('SELECT id FROM storage_list WHERE LOWER(name) = LOWER(?)', [$name]);
        }

        if ($dup) {
            return json_encode(['status' => 'failed', 'msg' => 'Storage Name Already Exists.']);
        }

        $now = date('Y-m-d H:i:s');
        if ($id === 0) {
            $save = $this->conn->query(
                'INSERT INTO storage_list (name, cost, description, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, ?)',
                [$name, $cost, $description, $status, $now, $now]
            );
            $sid = $save ? $this->conn->insert_id : 0;
            $msg = 'Storage details successfully added.';
        } else {
            $save = $this->conn->query(
                'UPDATE storage_list SET name = ?, cost = ?, description = ?, status = ?, date_updated = ? WHERE id = ?',
                [$name, $cost, $description, $status, $now, $id]
            );
            $sid = $id;
            $msg = 'Storage details has been updated successfully.';
        }

        if (!$save || $sid <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred while saving storage details.']);
        }

        if (isset($_FILES['img']) && ($_FILES['img']['tmp_name'] ?? '') !== '') {
            $fname = 'uploads/storages/' . $sid . '.png';
            $uploadRes = process_image_upload($_FILES['img'], base_app . $fname, 600, 500, true);
            if ($uploadRes['ok']) {
                $thumb = $fname . '?v=' . time();
                $this->conn->query('UPDATE storage_list SET thumbnail_path = ? WHERE id = ?', [$thumb, $sid]);
            } else {
                $msg .= ' But Image failed to upload: ' . $uploadRes['error'];
            }
        }

        $this->settings->set_flashdata('success', $msg);
        return json_encode(['status' => 'success', 'msg' => $msg, 'id' => $sid]);
    }

    public function delete_storage(): string
    {
        require_admin_role(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid storage ID.']);
        }

        $row = $this->conn->fetchOne('SELECT thumbnail_path FROM storage_list WHERE id = ?', [$id]);
        if (!$row) {
            return json_encode(['status' => 'failed', 'msg' => 'Storage not found.']);
        }

        $del = $this->conn->query('DELETE FROM storage_list WHERE id = ?', [$id]);
        if (!$del) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to delete storage.']);
        }

        if (!empty($row['thumbnail_path'])) {
            $thumbPath = explode('?', (string)$row['thumbnail_path'])[0];
            if (str_starts_with($thumbPath, 'uploads/storages/') && is_file(base_app . $thumbPath)) {
                @unlink(base_app . $thumbPath);
            }
        }

        $this->settings->set_flashdata('success', 'Storage has been deleted successfully.');
        return json_encode(['status' => 'success']);
    }

    public function save_booking(): string
    {
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            require_staff_auth(true);
        }

        $firstname = trim((string)($_POST['firstname'] ?? ''));
        $middlename = trim((string)($_POST['middlename'] ?? ''));
        $lastname = trim((string)($_POST['lastname'] ?? ''));
        $gender = trim((string)($_POST['gender'] ?? ''));
        $dob = trim((string)($_POST['dob'] ?? ''));
        $contact = trim((string)($_POST['contact'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $storageId = isset($_POST['storage_id']) ? (int)$_POST['storage_id'] : 0;
        $type = trim((string)($_POST['type'] ?? ''));
        $dateFrom = trim((string)($_POST['date_from'] ?? ''));
        $dateTo = trim((string)($_POST['date_to'] ?? ''));
        $otherInfo = trim((string)($_POST['other_info'] ?? ''));

        if ($firstname === '' || $lastname === '' || $contact === '' || $email === '' || $address === '' || $storageId <= 0 || $type === '' || $dateFrom === '' || $dateTo === '') {
            return json_encode(['status' => 'failed', 'msg' => 'Please complete all required booking fields.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please provide a valid email address.']);
        }

        if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid gender selection.']);
        }

        $allowedTypes = ['Fruits', 'Grains', 'Pulses', 'Vegetables', 'Dairy', 'Frozen Goods', 'Others'];
        if (!in_array($type, $allowedTypes, true)) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid commodity type selected.']);
        }

        $fromDt = DateTimeImmutable::createFromFormat('Y-m-d', $dateFrom);
        $toDt = DateTimeImmutable::createFromFormat('Y-m-d', $dateTo);
        if (!$fromDt || !$toDt || $fromDt->format('Y-m-d') !== $dateFrom || $toDt->format('Y-m-d') !== $dateTo) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid booking dates.']);
        }
        if ($toDt <= $fromDt) {
            return json_encode(['status' => 'failed', 'msg' => 'Date To must be after Date From.']);
        }

        $storage = $this->conn->fetchOne('SELECT id, name, cost, status FROM storage_list WHERE id = ?', [$storageId]);
        if (!$storage || (int)$storage['status'] !== 1) {
            return json_encode(['status' => 'failed', 'msg' => 'Selected cold storage is unavailable.']);
        }

        $days = (int)$fromDt->diff($toDt)->days;
        $costPerDay = (float)$storage['cost'];
        $amount = round($costPerDay * $days, 2);

        $clientName = $lastname . ', ' . $firstname . ($middlename !== '' ? ' ' . $middlename : '');
        $now = date('Y-m-d H:i:s');

        if ($id === 0) {
            $letters = range('A', 'Z');
            shuffle($letters);
            $prefix = substr(implode('', $letters), 0, 3) . '-' . date('Ym');
            $seq = 1;
            $bookCode = '';
            while ($seq <= 9999) {
                $candidate = $prefix . sprintf('%04d', $seq);
                $exists = $this->conn->fetchOne('SELECT id FROM booking_list WHERE book_code = ?', [$candidate]);
                if (!$exists) {
                    $bookCode = $candidate;
                    break;
                }
                $seq++;
            }
            if ($bookCode === '') {
                $bookCode = $prefix . random_int(1000, 9999);
            }

            $save = $this->conn->query(
                'INSERT INTO booking_list (book_code, client_name, storage_id, amount, date_from, date_to, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$bookCode, $clientName, $storageId, $amount, $dateFrom, $dateTo, 0, $now, null]
            );
            if (!$save || $this->conn->insert_id <= 0) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to submit booking. Please try again.']);
            }
            $eid = $this->conn->insert_id;
            $msg = 'Booking Details has successfully submitted. Your Booking Code is <b>' . e($bookCode) . '</b>.';
        } else {
            $existing = $this->conn->fetchOne('SELECT id, book_code, status FROM booking_list WHERE id = ?', [$id]);
            if (!$existing) {
                return json_encode(['status' => 'failed', 'msg' => 'Booking record not found.']);
            }
            $bookCode = $existing['book_code'];
            $status = isset($_POST['status']) && in_array((int)$_POST['status'], [0, 1, 2], true)
                ? (int)$_POST['status']
                : (int)$existing['status'];

            $save = $this->conn->query(
                'UPDATE booking_list SET client_name = ?, storage_id = ?, amount = ?, date_from = ?, date_to = ?, status = ?, date_updated = ? WHERE id = ?',
                [$clientName, $storageId, $amount, $dateFrom, $dateTo, $status, $now, $id]
            );
            if (!$save) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to update booking details.']);
            }
            $eid = $id;
            $msg = 'Booking details has been updated successfully.';
        }

        $metaFields = [
            'firstname' => $firstname,
            'middlename' => $middlename,
            'lastname' => $lastname,
            'gender' => $gender,
            'dob' => $dob,
            'contact' => $contact,
            'email' => $email,
            'address' => $address,
            'type' => $type,
            'cost' => (string)$costPerDay,
            'storing_days' => (string)$days,
            'other_info' => $otherInfo,
        ];

        $batch = [
            ['sql' => "DELETE FROM booking_details WHERE booking_id = ? AND meta_field != 'remarks'", 'params' => [$eid]],
        ];
        foreach ($metaFields as $field => $val) {
            $batch[] = [
                'sql' => 'INSERT INTO booking_details (booking_id, meta_field, meta_value) VALUES (?, ?, ?)',
                'params' => [$eid, $field, $val],
            ];
        }

        $batchOk = $this->conn->batch($batch);
        if ($batchOk === false) {
            if ($id === 0) {
                $this->conn->query('DELETE FROM booking_list WHERE id = ?', [$eid]);
            }
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred while saving booking details.']);
        }

        if ($id > 0) {
            $this->settings->set_flashdata('success', $msg);
        } else {
            $this->settings->set_flashdata('pop_msg', $msg);
        }

        return json_encode(['status' => 'success', 'msg' => $msg, 'book_code' => $bookCode]);
    }

    public function delete_booking(): string
    {
        require_staff_auth(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid booking ID.']);
        }

        $res = $this->conn->batch([
            ['sql' => 'DELETE FROM booking_details WHERE booking_id = ?', 'params' => [$id]],
            ['sql' => 'DELETE FROM booking_list WHERE id = ?', 'params' => [$id]],
        ]);

        if ($res === false) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to delete booking.']);
        }

        $this->settings->set_flashdata('success', 'Booking has been deleted successfully.');
        return json_encode(['status' => 'success']);
    }

    public function update_status(): string
    {
        require_staff_auth(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $status = isset($_POST['status']) ? (int)$_POST['status'] : -1;
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        if ($id <= 0 || !in_array($status, [0, 1, 2], true)) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid booking status payload.']);
        }

        $now = date('Y-m-d H:i:s');
        $res = $this->conn->batch([
            ['sql' => 'UPDATE booking_list SET status = ?, date_updated = ? WHERE id = ?', 'params' => [$status, $now, $id]],
            ['sql' => "DELETE FROM booking_details WHERE booking_id = ? AND meta_field = 'remarks'", 'params' => [$id]],
            ['sql' => "INSERT INTO booking_details (booking_id, meta_field, meta_value) VALUES (?, 'remarks', ?)", 'params' => [$id, $remarks]],
        ]);

        if ($res === false) {
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred while updating booking status.']);
        }

        $this->settings->set_flashdata('success', 'Booking Status has successfully updated.');
        return json_encode(['status' => 'success', 'msg' => 'Booking Status has successfully updated.']);
    }

    public function save_message(): string
    {
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            require_staff_auth(true);
        }

        $fullname = trim((string)($_POST['fullname'] ?? ''));
        $contact = trim((string)($_POST['contact'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if ($fullname === '' || $contact === '' || $email === '' || $message === '') {
            return json_encode(['status' => 'failed', 'msg' => 'All inquiry fields are required.']);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please provide a valid email address.']);
        }

        $now = date('Y-m-d H:i:s');
        if ($id === 0) {
            $save = $this->conn->query(
                'INSERT INTO message_list (fullname, contact, email, message, status, date_created) VALUES (?, ?, ?, ?, ?, ?)',
                [$fullname, $contact, $email, $message, 0, $now]
            );
            $msg = 'Your message has successfully sent.';
        } else {
            $save = $this->conn->query(
                'UPDATE message_list SET fullname = ?, contact = ?, email = ?, message = ? WHERE id = ?',
                [$fullname, $contact, $email, $message, $id]
            );
            $msg = 'Message details has been updated successfully.';
        }

        if (!$save) {
            return json_encode(['status' => 'failed', 'msg' => 'Unable to send your message. Please try again.']);
        }

        if ($id > 0) {
            $this->settings->set_flashdata('success', $msg);
        } else {
            $this->settings->set_flashdata('pop_msg', $msg);
        }

        return json_encode(['status' => 'success', 'msg' => $msg]);
    }

    public function delete_message(): string
    {
        require_staff_auth(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid message ID.']);
        }

        $del = $this->conn->query('DELETE FROM message_list WHERE id = ?', [$id]);
        if (!$del) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to delete message.']);
        }

        $this->settings->set_flashdata('success', 'Message has been deleted successfully.');
        return json_encode(['status' => 'success']);
    }
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
header('Content-Type: application/json');
switch ($action) {
    case 'save_storage':
        echo $Master->save_storage();
        break;
    case 'delete_storage':
        echo $Master->delete_storage();
        break;
    case 'save_booking':
        echo $Master->save_booking();
        break;
    case 'delete_booking':
        echo $Master->delete_booking();
        break;
    case 'save_message':
        echo $Master->save_message();
        break;
    case 'delete_message':
        echo $Master->delete_message();
        break;
    case 'update_status':
        echo $Master->update_status();
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 'failed', 'msg' => 'Unknown action.']);
        break;
}
