<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB(); $method = $_SERVER['REQUEST_METHOD'];

switch($method){
    case 'GET':
        $limit = intval($_GET['limit'] ?? 50);
        $role  = isset($_GET['role']) ? sanitize($db,$_GET['role']) : '';
        $id    = intval($_GET['actor_id'] ?? 0);
        $sql   = "SELECT * FROM ActivityLog";
        $where = [];
        if($role) $where[] = "Actor_Role='$role'";
        if($id)   $where[] = "Actor_ID=$id";
        if($where) $sql .= ' WHERE '.implode(' AND ',$where);
        $sql .= " ORDER BY Created_At DESC LIMIT $limit";
        respond(true,'Activity log.',$db->query($sql)->fetch_all(MYSQLI_ASSOC));
        break;
    case 'POST':
        $body = getBody();
        $role   = sanitize($db,$body['role']   ?? '');
        $id     = intval($body['actor_id']      ?? 0);
        $name   = sanitize($db,$body['name']   ?? '');
        $action = sanitize($db,$body['action'] ?? '');
        $detail = sanitize($db,$body['details']?? '');
        $ip     = $_SERVER['REMOTE_ADDR'] ?? '';
        $db->query("INSERT INTO ActivityLog (Actor_Role,Actor_ID,Actor_Name,Action,Details,IP_Address) VALUES ('$role',$id,'$name','$action','$detail','$ip')");
        respond(true,'Logged.',['id'=>$db->insert_id],201);
        break;
    default: respond(false,'Method not allowed.',null,405);
}
?>
