<?php
// ============================================================
//  STATS API — Dashboard summary numbers
//  GET /backend/stats/index.php
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();

$db = getDB();

$stats = [];

// Affluents
$r = $db->query("SELECT COUNT(*) AS total, SUM(Status='active') AS active, SUM(Status='pending') AS pending, SUM(Status='inactive') AS inactive FROM Affluent");
$stats['affluents'] = $r->fetch_assoc();

// Destitutes
$r = $db->query("SELECT COUNT(*) AS total, SUM(Status='waiting') AS waiting, SUM(Status='matched') AS matched, SUM(Status='supported') AS supported FROM Destitute");
$stats['destitutes'] = $r->fetch_assoc();

// Matches
$r = $db->query("SELECT COUNT(*) AS total, SUM(Status='proposed') AS proposed, SUM(Status='accepted') AS accepted, SUM(Status='completed') AS completed, SUM(Status='cancelled') AS cancelled FROM Matching");
$stats['matches'] = $r->fetch_assoc();

// Donation type breakdown
$r = $db->query("SELECT Match_Type, COUNT(*) AS count FROM Matching GROUP BY Match_Type");
$stats['types'] = $r->fetch_all(MYSQLI_ASSOC);

// Recent matches (last 5)
$r = $db->query("
    SELECT m.Match_ID, m.Match_Type, m.Status, m.Matched_At,
           CONCAT(a.F_name,' ',a.L_name) AS Affluent_Name,
           CONCAT(d.F_name,' ',d.L_name) AS Destitute_Name
    FROM Matching m
    LEFT JOIN Affluent  a ON m.Affluent_ID  = a.Affluent_ID
    LEFT JOIN Destitute d ON m.Destitute_ID = d.Kebele_ID
    ORDER BY m.Matched_At DESC LIMIT 5
");
$stats['recent_matches'] = $r->fetch_all(MYSQLI_ASSOC);

respond(true, 'Stats fetched.', $stats);
?>
