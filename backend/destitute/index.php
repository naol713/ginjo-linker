<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB(); $method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id   = intval($_GET['id']);
            $stmt = $db->prepare("SELECT * FROM Destitute WHERE Kebele_ID = ?");
            $stmt->bind_param('i', $id); $stmt->execute();
            $row  = $stmt->get_result()->fetch_assoc(); $stmt->close();
            $row ? respond(true,'Destitute found.',$row) : respond(false,'Not found.',null,404);
        } else {
            $search = isset($_GET['q']) ? '%'.$db->real_escape_string($_GET['q']).'%' : '%';
            $status = isset($_GET['status']) ? sanitize($db,$_GET['status']) : '';
            $sql = "SELECT d.*,a.F_name AS Admin_F,a.L_name AS Admin_L FROM Destitute d LEFT JOIN Admin a ON d.Admin_ID=a.Admin_ID WHERE (d.F_name LIKE ? OR d.L_name LIKE ?)";
            if($status) $sql .= " AND d.Status='$status'";
            $sql .= " ORDER BY d.Registered_At DESC";
            $stmt = $db->prepare($sql); $stmt->bind_param('ss',$search,$search); $stmt->execute();
            respond(true,'Destitutes fetched.',$stmt->get_result()->fetch_all(MYSQLI_ASSOC));
            $stmt->close();
        }
        break;
    case 'POST':
        $body          = getBody();
        $f_name        = sanitize($db,$body['f_name']        ?? '');
        $m_name        = sanitize($db,$body['m_name']        ?? '');
        $l_name        = sanitize($db,$body['l_name']        ?? '');
        $phone         = sanitize($db,$body['phone']         ?? '');
        $dob           = sanitize($db,$body['dob']           ?? '');
        $age           = intval($body['age']                 ?? 0);
        $zone          = sanitize($db,$body['zone']          ?? '');
        $kebele        = sanitize($db,$body['kebele']        ?? '');
        $city          = sanitize($db,$body['city']          ?? '');
        $address       = sanitize($db,$body['address']       ?? '');
        $finance       = intval($body['finance']             ?? 0);
        $health        = intval($body['health']              ?? 0);
        $material      = intval($body['material']            ?? 0);
        $goal_amount   = floatval($body['goal_amount']       ?? 0);
        $story         = sanitize($db,$body['story']         ?? '');
        $notes         = sanitize($db,$body['notes']         ?? '');
        $cbe_account   = sanitize($db,$body['cbe_account']   ?? '');
        $cbe_acc_name  = sanitize($db,$body['cbe_account_name'] ?? '');
        $telebirr_no   = sanitize($db,$body['telebirr_no']   ?? '');
        $admin_id      = intval($body['admin_id']            ?? 1);
        if (!$f_name || !$l_name) respond(false,'First and last name required.',null,400);
        $stmt = $db->prepare("INSERT INTO Destitute (F_name,M_name,L_name,Phone_No,Date_of_Birth,Age,Zone,Kebele,City,Address,Finance,Health,Material,Goal_Amount,Story,Notes,CBE_Account,CBE_Account_Name,Telebirr_No,Admin_ID) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssissssiiiidssssi',$f_name,$m_name,$l_name,$phone,$dob,$age,$zone,$kebele,$city,$address,$finance,$health,$material,$goal_amount,$story,$notes,$cbe_account,$cbe_acc_name,$telebirr_no,$admin_id);
        if($stmt->execute()){
            respond(true,'Destitute registered.',['id'=>$db->insert_id],201);
        } else {
            respond(false,'Failed: '.$db->error,null,500);
        }
        $stmt->close();
        break;
    case 'PUT':
        $body     = getBody(); $id = intval($body['id'] ?? 0);
        if(!$id) respond(false,'ID required.',null,400);
        $status        = sanitize($db,$body['status']          ?? 'waiting');
        $finance       = intval($body['finance']               ?? 0);
        $health        = intval($body['health']                ?? 0);
        $material      = intval($body['material']              ?? 0);
        $raised        = floatval($body['raised_amount']       ?? 0);
        $cbe_account   = sanitize($db,$body['cbe_account']     ?? '');
        $cbe_acc_name  = sanitize($db,$body['cbe_account_name'] ?? '');
        $telebirr_no   = sanitize($db,$body['telebirr_no']     ?? '');
        $story         = sanitize($db,$body['story']           ?? '');
        $notes         = sanitize($db,$body['notes']           ?? '');
        $stmt = $db->prepare("UPDATE Destitute SET Finance=?,Health=?,Material=?,Status=?,Raised_Amount=?,CBE_Account=?,CBE_Account_Name=?,Telebirr_No=?,Story=?,Notes=? WHERE Kebele_ID=?");
        $stmt->bind_param('iiisdsssss i',$finance,$health,$material,$status,$raised,$cbe_account,$cbe_acc_name,$telebirr_no,$story,$notes,$id);
        $stmt->execute() ? respond(true,'Updated.') : respond(false,'Failed.',null,500);
        $stmt->close();
        break;
    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        if(!$id) respond(false,'ID required.',null,400);
        $stmt = $db->prepare("DELETE FROM Destitute WHERE Kebele_ID=?");
        $stmt->bind_param('i',$id);
        $stmt->execute() ? respond(true,'Deleted.') : respond(false,'Failed.',null,500);
        $stmt->close();
        break;
    default: respond(false,'Method not allowed.',null,405);
}
?>
