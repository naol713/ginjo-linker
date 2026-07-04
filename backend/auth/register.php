<?php
// ============================================================
//  AUTH — Register Affluent
//  POST /backend/auth/register.php
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
requireMethod('POST');

$body     = getBody();
$db       = getDB();

$f_name   = sanitize($db, $body['f_name']   ?? '');
$m_name   = sanitize($db, $body['m_name']   ?? '');
$l_name   = sanitize($db, $body['l_name']   ?? '');
$email    = sanitize($db, $body['email']    ?? '');
$phone    = sanitize($db, $body['phone']    ?? '');
$password = trim($body['password']          ?? '');
$country  = sanitize($db, $body['country']  ?? '');
$region   = sanitize($db, $body['region']   ?? '');
$city     = sanitize($db, $body['city']     ?? '');
$address  = sanitize($db, $body['address']  ?? '');
$finance  = intval($body['finance']  ?? 0);
$health   = intval($body['health']   ?? 0);
$material = intval($body['material'] ?? 0);

if (!$f_name || !$l_name || !$email || !$phone || !$password) {
    respond(false, 'Required: first name, last name, email, phone, password.', null, 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Invalid email format.', null, 400);
}
if (strlen($password) < 8) {
    respond(false, 'Password must be at least 8 characters.', null, 400);
}

$check = $db->prepare("SELECT Affluent_ID FROM Affluent WHERE Email = ?");
$check->bind_param('s', $email);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    respond(false, 'An account with this email already exists.', null, 409);
}
$check->close();

$hash = password_hash($password, PASSWORD_BCRYPT);

// 13 params: s s s s s s s s s s i i i
$stmt = $db->prepare("
    INSERT INTO Affluent
      (F_name, M_name, L_name, Phone_No, Email, Password_Hash,
       Country, Region, City, Address, Finance, Health, Material, Status)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'active')
");
$stmt->bind_param(
    'ssssssssssiii',
    $f_name, $m_name, $l_name, $phone, $email, $hash,
    $country, $region, $city, $address,
    $finance, $health, $material
);

if ($stmt->execute()) {
    respond(true, 'Registration successful. You can now log in.', ['id' => $db->insert_id], 201);
} else {
    respond(false, 'Registration failed: ' . $db->error, null, 500);
}
$stmt->close();
?>
