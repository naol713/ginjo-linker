<?php
// ============================================================
//  AGENT API — CRUD
//  GET    /backend/agent/index.php          → list all
//  GET    /backend/agent/index.php?id=1     → single
//  POST   /backend/agent/index.php          → create
//  PUT    /backend/agent/index.php          → update
//  DELETE /backend/agent/index.php?id=1     → delete
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':
        if (isset($_GET['id'])) {
            $id   = intval($_GET['id']);
            $stmt = $db->prepare("SELECT * FROM Agent WHERE Branch_ID = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row  = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $row
                ? respond(true, 'Agent found.', $row)
                : respond(false, 'Not found.', null, 404);
        } else {
            $result = $db->query("SELECT * FROM Agent ORDER BY Branch_ID ASC");
            respond(true, 'Agents fetched.', $result->fetch_all(MYSQLI_ASSOC));
        }
        break;

    case 'POST':
        $body        = getBody();
        $branch_name = sanitize($db, $body['branch_name'] ?? '');
        $phone       = sanitize($db, $body['phone']       ?? '');
        $office_no   = sanitize($db, $body['office_no']   ?? '');
        $country     = sanitize($db, $body['country']     ?? 'Ethiopia');
        $region      = sanitize($db, $body['region']      ?? '');
        $city        = sanitize($db, $body['city']        ?? '');
        $address     = sanitize($db, $body['address']     ?? '');
        $admin_id    = intval($body['admin_id']           ?? 1);

        if (!$branch_name) {
            respond(false, 'Branch name is required.', null, 400);
        }

        $stmt = $db->prepare("
            INSERT INTO Agent (Branch_name, Phone_No, Office_No, Country, Region, City, Address, Admin_ID)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param('sssssssi', $branch_name, $phone, $office_no, $country, $region, $city, $address, $admin_id);
        $stmt->execute()
            ? respond(true, 'Agent added.', ['id' => $db->insert_id], 201)
            : respond(false, 'Insert failed: ' . $db->error, null, 500);
        $stmt->close();
        break;

    case 'PUT':
        $body        = getBody();
        $id          = intval($body['id'] ?? 0);
        if (!$id) respond(false, 'ID required.', null, 400);

        $branch_name = sanitize($db, $body['branch_name'] ?? '');
        $phone       = sanitize($db, $body['phone']       ?? '');
        $city        = sanitize($db, $body['city']        ?? '');
        $region      = sanitize($db, $body['region']      ?? '');
        $address     = sanitize($db, $body['address']     ?? '');

        $stmt = $db->prepare("UPDATE Agent SET Branch_name=?,Phone_No=?,City=?,Region=?,Address=? WHERE Branch_ID=?");
        $stmt->bind_param('sssssi', $branch_name, $phone, $city, $region, $address, $id);
        $stmt->execute()
            ? respond(true, 'Agent updated.')
            : respond(false, 'Update failed: ' . $db->error, null, 500);
        $stmt->close();
        break;

    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) respond(false, 'ID required.', null, 400);
        $stmt = $db->prepare("DELETE FROM Agent WHERE Branch_ID=?");
        $stmt->bind_param('i', $id);
        $stmt->execute()
            ? respond(true, 'Agent deleted.')
            : respond(false, 'Delete failed.', null, 500);
        $stmt->close();
        break;

    default:
        respond(false, 'Method not allowed.', null, 405);
}
?>
