<?php
// ============================================================
//  AUTH — Login (Admin + Affluent)
//  POST /backend/auth/login.php
//  Body: { "email": "", "password": "", "role": "admin|affluent" }
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
requireMethod('POST');

$body     = getBody();
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');
$role     = trim($body['role']     ?? 'affluent');

if (!$email || !$password) {
    respond(false, 'Email and password are required.', null, 400);
}

$db = getDB();

if ($role === 'admin') {
    $stmt = $db->prepare("SELECT Admin_ID, F_name, L_name, Email, Password_Hash, Position FROM Admin WHERE Email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();
    $stmt->close();

    if (!$user || !password_verify($password, $user['Password_Hash'])) {
        respond(false, 'Invalid email or password.', null, 401);
    }

    $_SESSION['user_id']   = $user['Admin_ID'];
    $_SESSION['user_role'] = 'admin';
    $_SESSION['user_name'] = $user['F_name'] . ' ' . $user['L_name'];

    respond(true, 'Login successful.', [
        'role'     => 'admin',
        'id'       => $user['Admin_ID'],
        'name'     => $user['F_name'] . ' ' . $user['L_name'],
        'email'    => $user['Email'],
        'position' => $user['Position'],
    ]);

} else {
    $stmt = $db->prepare("SELECT Affluent_ID, F_name, M_name, L_name, Email, Password_Hash, Status FROM Affluent WHERE Email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();
    $stmt->close();

    if (!$user || !password_verify($password, $user['Password_Hash'])) {
        respond(false, 'Invalid email or password.', null, 401);
    }

    if ($user['Status'] === 'pending') {
        respond(false, 'Your account is pending admin approval.', null, 403);
    }

    $_SESSION['user_id']   = $user['Affluent_ID'];
    $_SESSION['user_role'] = 'affluent';
    $mname = trim($user['M_name'] ?? '');
    $_SESSION['user_name'] = trim($user['F_name'] . ($mname ? ' ' . $mname : ''));

    respond(true, 'Login successful.', [
        'role'  => 'affluent',
        'id'    => $user['Affluent_ID'],
        'name'  => trim($user['F_name'] . ($mname ? ' ' . $mname : '')),
        'email' => $user['Email'],
        'status'=> $user['Status'],
    ]);
}
?>
