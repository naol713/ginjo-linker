<?php
// ============================================================
//  MATCHING ENGINE
//  Matches affluents ↔ destitutes by donation type
//  GET  /backend/match/index.php              → list matches
//  POST /backend/match/index.php              → create match
//  PUT  /backend/match/index.php              → update status
//  GET  /backend/match/auto.php?affluent_id=1 → auto-suggest
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── AUTO SUGGEST ───────────────────────────────────────────
if ($action === 'auto') {
    $affluent_id = intval($_GET['affluent_id'] ?? 0);
    if (!$affluent_id) respond(false,'affluent_id required.',null,400);

    // Get affluent donation capabilities
    $stmt = $db->prepare("SELECT Finance,Health,Material FROM Affluent WHERE Affluent_ID=? AND Status='active'");
    $stmt->bind_param('i',$affluent_id);
    $stmt->execute();
    $affluent = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$affluent) respond(false,'Affluent not found or inactive.',null,404);

    // Find destitutes whose needs match affluent's capabilities
    // and not yet matched with this affluent
    $conditions = [];
    if ($affluent['Finance'])  $conditions[] = "d.Finance=1";
    if ($affluent['Health'])   $conditions[] = "d.Health=1";
    if ($affluent['Material']) $conditions[] = "d.Material=1";

    if (empty($conditions)) respond(true,'No donation types selected.',[] );

    $where = '(' . implode(' OR ', $conditions) . ')';

    $sql = "SELECT d.*, 
                   CASE WHEN d.Finance=1  AND {$affluent['Finance']}=1  THEN 1 ELSE 0 END AS finance_match,
                   CASE WHEN d.Health=1   AND {$affluent['Health']}=1   THEN 1 ELSE 0 END AS health_match,
                   CASE WHEN d.Material=1 AND {$affluent['Material']}=1 THEN 1 ELSE 0 END AS material_match
            FROM Destitute d
            WHERE $where
              AND d.Status='waiting'
              AND d.Kebele_ID NOT IN (
                  SELECT Destitute_ID FROM Matching
                  WHERE Affluent_ID=? AND Status IN ('proposed','accepted')
              )
            ORDER BY d.Registered_At ASC
            LIMIT 20";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i',$affluent_id);
    $stmt->execute();
    $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    respond(true,'Suggested matches.', $matches);
}

switch ($method) {

    // ── LIST ───────────────────────────────────────────────
    case 'GET':
        $sql = "SELECT m.*,
                       CONCAT(a.F_name,' ',a.M_name) AS Affluent_Name,
                       CONCAT(d.F_name,' ',d.M_name) AS Destitute_Name,
                       GROUP_CONCAT(wt.Note SEPARATOR ' | ') AS Donation_Note
                FROM Matching m
                LEFT JOIN Affluent a ON m.Affluent_ID=a.Affluent_ID
                LEFT JOIN Destitute d ON m.Destitute_ID=d.Kebele_ID
                LEFT JOIN WalletTransaction wt ON m.Match_ID=wt.Match_ID AND wt.Txn_Type='donation'
                GROUP BY m.Match_ID
                ORDER BY COALESCE(MAX(wt.Created_At), m.Matched_At) DESC";
        $result = $db->query($sql);
        respond(true,'Matches fetched.', $result->fetch_all(MYSQLI_ASSOC));
        break;

    // ── CREATE ─────────────────────────────────────────────
    case 'POST':
        $body        = getBody();
        $affluent_id = intval($body['affluent_id'] ?? 0);
        $destitute_id= intval($body['destitute_id']?? 0);
        $type        = sanitize($db,$body['type'] ?? 'Finance');

        if (!$affluent_id || !$destitute_id) {
            respond(false,'affluent_id and destitute_id required.',null,400);
        }

        $stmt = $db->prepare("INSERT INTO Matching (Affluent_ID,Destitute_ID,Match_Type) VALUES (?,?,?)");
        $stmt->bind_param('iis',$affluent_id,$destitute_id,$type);

        if ($stmt->execute()) {
            // Update destitute status to matched
            $db->query("UPDATE Destitute SET Status='matched' WHERE Kebele_ID=$destitute_id");
            respond(true,'Match created.',['id'=>$db->insert_id],201);
        } else {
            respond(false,'Failed: '.$db->error,null,500);
        }
        $stmt->close();
        break;

    // ── UPDATE STATUS ──────────────────────────────────────
    case 'PUT':
        $body   = getBody();
        $id     = intval($body['id']     ?? 0);
        $status = sanitize($db,$body['status'] ?? 'accepted');

        if (!$id) respond(false,'Match ID required.',null,400);

        $stmt = $db->prepare("UPDATE Matching SET Status=? WHERE Match_ID=?");
        $stmt->bind_param('si',$status,$id);

        if ($stmt->execute()) {
            // If completed, update destitute to supported and WalletTransaction to completed
            if ($status === 'completed') {
                $r = $db->query("SELECT Destitute_ID FROM Matching WHERE Match_ID=$id");
                $row = $r->fetch_assoc();
                if ($row) {
                    $db->query("UPDATE Destitute SET Status='supported' WHERE Kebele_ID={$row['Destitute_ID']}");
                }
                $db->query("UPDATE WalletTransaction SET Status='completed' WHERE Match_ID=$id AND Txn_Type='donation'");
            }
            respond(true,'Match status updated.');
        } else {
            respond(false,'Update failed.',null,500);
        }
        $stmt->close();
        break;

    default:
        respond(false,'Method not allowed.',null,405);
}
?>
