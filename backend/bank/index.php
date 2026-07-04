<?php
// ============================================================
//  BANK API — Read-Only Info
//  GinjoLinker does NOT process real bank transactions.
//  This endpoint returns bank partner information only.
//  GET /backend/bank/index.php
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(false, 'Method not allowed.', null, 405);
}

$result = $db->query("SELECT * FROM Bank ORDER BY Bank_ID ASC");
$banks  = $result->fetch_all(MYSQLI_ASSOC);

respond(true, 'Bank information fetched.', $banks);
?>
