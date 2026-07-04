<?php
// ============================================================
//  AFFLUENT API — CRUD
//  GET    /backend/affluent/index.php
//  POST   /backend/affluent/index.php   (admin creates)
//  PUT    /backend/affluent/index.php   (update status/info)
//  DELETE /backend/affluent/index.php?id=1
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
            $stmt = $db->prepare("SELECT Affluent_ID,F_name,M_name,L_name,Phone_No,Email,Country,Region,City,Address,Finance,Health,Material,Status,Created_At FROM Affluent WHERE Affluent_ID=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $row ? respond(true,'Affluent found.',$row) : respond(false,'Not found.',null,404);
        } else {
            $status = $_GET['status'] ?? '';
            $search = isset($_GET['q']) ? '%'.$db->real_escape_string($_GET['q']).'%' : '%';
            $sql = "SELECT Affluent_ID,F_name,M_name,L_name,Phone_No,Email,Country,City,Finance,Health,Material,Status,Created_At
                    FROM Affluent WHERE (F_name LIKE ? OR L_name LIKE ? OR Email LIKE ?)";
            if ($status) $sql .= " AND Status='".$db->real_escape_string($status)."'";
            $sql .= " ORDER BY Created_At DESC";
            $stmt = $db->prepare($sql);
            $stmt->bind_param('sss', $search, $search, $search);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            respond(true, 'Affluents fetched.', $rows);
        }
        break;

    case 'PUT':
        $body   = getBody();
        $id     = intval($body['id'] ?? 0);
        if (!$id) respond(false,'ID required.',null,400);

        $fname    = sanitize($db, $body['f_name']   ?? '');
        $mname    = sanitize($db, $body['m_name']   ?? '');
        $lname    = sanitize($db, $body['l_name']   ?? '');
        $phone    = sanitize($db, $body['phone']    ?? '');
        $city     = sanitize($db, $body['city']     ?? '');
        $region   = sanitize($db, $body['region']   ?? '');
        $country  = sanitize($db, $body['country']  ?? '');
        $status   = sanitize($db, $body['status']   ?? 'active');
        $finance  = intval($body['finance']  ?? 0);
        $health   = intval($body['health']   ?? 0);
        $material = intval($body['material'] ?? 0);

        if ($fname && $lname) {
            $stmt = $db->prepare("UPDATE Affluent SET F_name=?, M_name=?, L_name=?, Phone_No=?, City=?, Region=?, Country=?, Finance=?, Health=?, Material=?, Status=? WHERE Affluent_ID=?");
            $stmt->bind_param('sssssssiiisi', $fname, $mname, $lname, $phone, $city, $region, $country, $finance, $health, $material, $status, $id);
        } else {
            $stmt = $db->prepare("UPDATE Affluent SET Finance=?, Health=?, Material=?, Status=? WHERE Affluent_ID=?");
            $stmt->bind_param('iiisi', $finance, $health, $material, $status, $id);
        }

        $stmt->execute()
            ? respond(true,'Affluent updated.')
            : respond(false,'Update failed: '.$db->error,null,500);
        $stmt->close();
        break;

    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) respond(false,'ID required.',null,400);
        $stmt = $db->prepare("DELETE FROM Affluent WHERE Affluent_ID=?");
        $stmt->bind_param('i',$id);
        $stmt->execute()
            ? respond(true,'Affluent deleted.')
            : respond(false,'Delete failed.',null,500);
        $stmt->close();
        break;

    default:
        respond(false,'Method not allowed.',null,405);
}
?>
