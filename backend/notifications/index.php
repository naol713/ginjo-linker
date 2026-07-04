<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB(); $method = $_SERVER['REQUEST_METHOD'];

switch($method){
    case 'GET':
        $role = sanitize($db,$_GET['role']??'affluent');
        $id   = intval($_GET['user_id']??0);
        if(!$id){ respond(false,'user_id required.',null,400); }
        if($role === 'admin'){
            $stmt = $db->prepare("SELECT * FROM Notifications WHERE User_Role='admin' ORDER BY Created_At DESC LIMIT 30");
            $stmt->execute();
        } else {
            $stmt = $db->prepare("SELECT * FROM Notifications WHERE User_Role=? AND User_ID=? ORDER BY Created_At DESC LIMIT 30");
            $stmt->bind_param('si',$role,$id); $stmt->execute();
        }
        $notifs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        $unread = array_sum(array_column($notifs,'Is_Read'===0?'Is_Read':[]));
        $unread = count(array_filter($notifs, fn($n)=>$n['Is_Read']==0));
        respond(true,'Notifications.',['notifications'=>$notifs,'unread'=>$unread]);
        break;
    case 'PUT':
        // Mark all as read
        $body = getBody();
        $role = sanitize($db,$body['role']??'affluent');
        $id   = intval($body['user_id']??0);
        if($role === 'admin') {
            $db->query("UPDATE Notifications SET Is_Read=1 WHERE User_Role='admin'");
        } else {
            $db->query("UPDATE Notifications SET Is_Read=1 WHERE User_Role='$role' AND User_ID=$id");
        }
        respond(true,'Marked as read.');
        break;
    case 'POST':
        // Create notification (internal use)
        $body    = getBody();
        $role    = sanitize($db,$body['role']   ?? '');
        $uid     = intval($body['user_id']       ?? 0);
        $type    = sanitize($db,$body['type']    ?? '');
        $title   = sanitize($db,$body['title']   ?? '');
        $message = sanitize($db,$body['message'] ?? '');
        $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('$role',$uid,'$type','$title','$message')");
        respond(true,'Notification created.',['id'=>$db->insert_id],201);
        break;
    default: respond(false,'Method not allowed.',null,405);
}
?>
