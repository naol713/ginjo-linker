<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB(); $method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'summary') {
        // Fetch donors with unread counts and last message time for admin
        $sql = "SELECT a.Affluent_ID, a.F_name, a.M_name, a.L_name, a.City,
                       (SELECT COUNT(*) FROM Chat WHERE Receiver_Role='admin' AND Sender_Role='affluent' AND Sender_ID=a.Affluent_ID AND Is_Read=0) AS unread_count,
                       (SELECT MAX(Sent_At) FROM Chat WHERE (Sender_ID=a.Affluent_ID AND Sender_Role='affluent') OR (Receiver_ID=a.Affluent_ID AND Receiver_Role='affluent')) AS last_msg_time
                FROM Affluent a
                WHERE a.Status='active'
                ORDER BY unread_count DESC, last_msg_time DESC";
        $r = $db->query($sql);
        respond(true, 'Chat summary.', $r->fetch_all(MYSQLI_ASSOC));
        return;
    }
    if (isset($_GET['unread'])) {
        $role = sanitize($db, $_GET['role'] ?? 'affluent');
        $id   = intval($_GET['user_id'] ?? 0);
        $r    = $db->query("SELECT COUNT(*) AS cnt FROM Chat WHERE Receiver_Role='$role' AND Receiver_ID=$id AND Is_Read=0");
        respond(true, 'Unread count.', $r->fetch_assoc());
        return;
    }
    $admin_id    = intval($_GET['admin_id']    ?? 1);
    $affluent_id = intval($_GET['affluent_id'] ?? 0);
    if (!$affluent_id) respond(false, 'affluent_id required.', null, 400);
    // Mark messages as read for receiver
    $db->query("UPDATE Chat SET Is_Read=1 WHERE Receiver_Role='admin'    AND Receiver_ID=$admin_id    AND Sender_ID=$affluent_id AND Sender_Role='affluent'");
    $db->query("UPDATE Chat SET Is_Read=1 WHERE Receiver_Role='affluent' AND Receiver_ID=$affluent_id AND Sender_ID=$admin_id    AND Sender_Role='admin'");
    $stmt = $db->prepare("
        SELECT * FROM Chat
        WHERE (Sender_Role='admin'    AND Sender_ID=? AND Receiver_ID=?)
           OR (Sender_Role='affluent' AND Sender_ID=? AND Receiver_ID=?)
        ORDER BY Sent_At ASC LIMIT 100
    ");
    $stmt->bind_param('iiii', $admin_id, $affluent_id, $affluent_id, $admin_id);
    $stmt->execute();
    respond(true, 'Messages.', $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    $stmt->close();
} elseif ($method === 'POST') {
    $body         = getBody();
    $sender_role  = sanitize($db, $body['sender_role']   ?? '');
    $sender_id    = intval($body['sender_id']             ?? 0);
    $receiver_role= sanitize($db, $body['receiver_role'] ?? '');
    $receiver_id  = intval($body['receiver_id']           ?? 0);
    $message      = sanitize($db, $body['message']        ?? '');
    if (!$message || !$sender_id || !$receiver_id) {
        respond(false, 'sender_id, receiver_id, message required.', null, 400);
    }
    $res = $db->query("INSERT INTO Chat (Sender_Role,Sender_ID,Receiver_Role,Receiver_ID,Message)
                       VALUES ('$sender_role',$sender_id,'$receiver_role',$receiver_id,'$message')");
    if ($res) {
        // Notify receiver
        $title = $sender_role === 'admin' ? 'New message from Admin' : 'New message from Donor';
        $preview = substr($message, 0, 100);
        $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message)
                    VALUES ('$receiver_role',$receiver_id,'chat','$title','$preview')");
        // Log
        $db->query("INSERT INTO ActivityLog (Actor_Role,Actor_ID,Action,Details)
                    VALUES ('$sender_role',$sender_id,'Sent chat message','To $receiver_role #$receiver_id')");
        respond(true, 'Message sent.', ['id' => $db->insert_id], 201);
    } else {
        respond(false, 'Failed: ' . $db->error, null, 500);
    }
} else {
    respond(false, 'Method not allowed.', null, 405);
}
?>
