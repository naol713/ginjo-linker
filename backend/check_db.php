<?php
require_once 'config/db.php';
$db = getDB();
$res = $db->query('SHOW CREATE TABLE Destitute');
print_r($res->fetch_assoc());
?>
