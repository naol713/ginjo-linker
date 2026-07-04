<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB(); $body = getBody(); $method = $_SERVER['REQUEST_METHOD'];
requireMethod('POST');

$action = $body['action'] ?? '';

if($action === 'request'){
    $email = sanitize($db, $body['email'] ?? '');
    if(!$email){ respond(false,'Email required.',null,400); }
    $stmt = $db->prepare("SELECT Affluent_ID,F_name FROM Affluent WHERE Email=?");
    $stmt->bind_param('s',$email); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if(!$user){ respond(false,'No account found with this email.',null,404); }
    // Generate token
    $token  = bin2hex(random_bytes(32));
    $stmt = $db->prepare("UPDATE Affluent SET Reset_Token=?, Reset_Expiry=DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE Email=?");
    $stmt->bind_param('ss',$token,$email); $stmt->execute(); $stmt->close();
    // In a real system, send email here. We simulate by returning the token.
    respond(true,'Password reset token generated. In a live system, this would be emailed.',['token'=>$token,'note'=>'Use this token to reset your password. Valid for 1 hour.']);

} elseif($action === 'reset'){
    $token    = sanitize($db, $body['token']    ?? '');
    $password = $body['password'] ?? '';
    if(!$token||!$password){ respond(false,'Token and password required.',null,400); }
    if(strlen($password)<8){ respond(false,'Password must be at least 8 characters.',null,400); }
    $stmt = $db->prepare("SELECT Affluent_ID FROM Affluent WHERE Reset_Token=? AND Reset_Expiry > NOW()");
    $stmt->bind_param('s',$token); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if(!$user){ respond(false,'Invalid or expired reset token.',null,400); }
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE Affluent SET Password_Hash=?, Reset_Token=NULL, Reset_Expiry=NULL WHERE Affluent_ID=?");
    $stmt->bind_param('si',$hash,$user['Affluent_ID']); $stmt->execute(); $stmt->close();
    respond(true,'Password reset successfully. You can now log in.');
} else {
    respond(false,'Invalid action. Use: request or reset.',null,400);
}
?>
