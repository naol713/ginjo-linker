<?php
// ============================================================
//  WALLET API
//  GET  ?affluent_id=X          → wallet balance + transactions
//  POST action=topup            → request a wallet top-up
//  POST action=donate           → record a donation from wallet
//  PUT  action=confirm          → admin confirms a top-up
//  PUT  action=reject           → admin rejects a top-up
//  GET  ?action=pending         → admin: list pending top-ups
// ============================================================
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $affluent_id = intval($_GET['affluent_id'] ?? 0);
            if (!$affluent_id) respond(false,'affluent_id required.',null,400);
            $stmt = $db->prepare("SELECT Wallet_Balance FROM Affluent WHERE Affluent_ID=?");
            $stmt->bind_param('i',$affluent_id); $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
            $balance = $row ? floatval($row['Wallet_Balance']) : 0;
            $stmt = $db->prepare("SELECT wt.*, CONCAT(d.F_name,' ',d.L_name) AS Destitute_Name FROM WalletTransaction wt LEFT JOIN Destitute d ON wt.Destitute_ID=d.Kebele_ID WHERE wt.Affluent_ID=? ORDER BY wt.Created_At DESC LIMIT 50");
            $stmt->bind_param('i',$affluent_id); $stmt->execute();
            $txns = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
            respond(true,'Wallet data.',['balance'=>$balance,'transactions'=>$txns]);
        break;

    case 'POST':
        $body        = getBody();
        $action      = sanitize($db, $body['action'] ?? 'topup');
        $affluent_id = intval($body['affluent_id'] ?? 0);
        if (!$affluent_id) respond(false,'affluent_id required.',null,400);

        if ($action === 'topup') {
            $amount  = floatval($body['amount']    ?? 0);
            $method_ = sanitize($db,$body['method'] ?? 'CBE');
            if ($amount <= 0) respond(false,'Amount must be positive.',null,400);
            $txn_ref = 'GL-'.time().rand(100,999);
            // Credit wallet immediately — no admin approval needed
            $stmt = $db->prepare("UPDATE Affluent SET Wallet_Balance=Wallet_Balance+? WHERE Affluent_ID=?");
            $stmt->bind_param('di',$amount,$affluent_id); $stmt->execute(); $stmt->close();
            // Record as completed straight away
            $stmt = $db->prepare("INSERT INTO WalletTransaction (Affluent_ID,Txn_Type,Method,Amount,Reference,Status) VALUES (?,'topup',?,?,?,'completed')");
            $stmt->bind_param('isds',$affluent_id,$method_,$amount,$txn_ref);
            if ($stmt->execute()) {
                // Fetch new balance to return
                $bStmt = $db->prepare("SELECT Wallet_Balance FROM Affluent WHERE Affluent_ID=?");
                $bStmt->bind_param('i',$affluent_id); $bStmt->execute();
                $bRow  = $bStmt->get_result()->fetch_assoc(); $bStmt->close();
                $new_balance = floatval($bRow['Wallet_Balance'] ?? 0);
                
                // Notify Admin
                $aStmt = $db->prepare("SELECT CONCAT(F_name,' ',L_name) AS aname FROM Affluent WHERE Affluent_ID=?");
                $aStmt->bind_param('i',$affluent_id); $aStmt->execute();
                $aRow = $aStmt->get_result()->fetch_assoc(); $aStmt->close();
                $aname = $aRow['aname'] ?? 'Donor';
                $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('admin',1,'wallet','Wallet Top-Up','{$aname} topped up ETB ".number_format($amount,2)." via {$method_}.')");
                
                // Notify Donor
                $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('affluent',$affluent_id,'wallet','Wallet Topped Up!','Your wallet has been credited with ETB ".number_format($amount,2)." via {$method_}.')");

                respond(true,'Wallet topped up successfully!',['ref'=>$txn_ref,'new_balance'=>$new_balance],201);
            } else {
                respond(false,'Failed: '.$db->error,null,500);
            }
            $stmt->close();

        } elseif ($action === 'donate') {
            $destitute_id = intval($body['destitute_id'] ?? 0);
            $match_id     = intval($body['match_id']     ?? 0);
            $amount       = floatval($body['amount']     ?? 0);
            $note         = sanitize($db,$body['note']   ?? '');
            $method_val   = sanitize($db,$body['method'] ?? '');
            $quantity     = intval($body['quantity']     ?? 0);
            $unit         = sanitize($db,$body['unit']   ?? '');

            // Check if this is a physical (Health/Material) donation or Finance
            $is_physical = false;
            $match_type = 'Finance';
            if ($match_id) {
                $mres = $db->query("SELECT Match_Type FROM Matching WHERE Match_ID=$match_id");
                if ($mres && $mrow = $mres->fetch_assoc()) {
                    $match_type = $mrow['Match_Type'];
                    if ($match_type !== 'Finance') {
                        $is_physical = true;
                    }
                }
            }
            if ($method_val === 'Health Aid' || $method_val === 'Material Goods' || $method_val === 'Health' || $method_val === 'Material') {
                $is_physical = true;
            }

            $stmt = $db->prepare("SELECT Wallet_Balance FROM Affluent WHERE Affluent_ID=?");
            $stmt->bind_param('i',$affluent_id); $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
            $balance = floatval($row['Wallet_Balance'] ?? 0);

            if ($is_physical) {
                // Physical donations don't deduct wallet and don't require positive ETB amount
                $amount = 0;
                if ($method_val !== 'Health Aid' && $method_val !== 'Material Goods') {
                    if ($match_type === 'Health') {
                        $method_val = 'Health Aid';
                    } elseif ($match_type === 'Material') {
                        $method_val = 'Material Goods';
                    } else {
                        $method_val = $match_type;
                    }
                }
            } else {
                if (empty($method_val)) {
                    $method_val = 'CBE';
                }
                if ($amount <= 0) respond(false,'Amount must be positive.',null,400);
                if ($balance < $amount) respond(false,'Insufficient wallet balance. Please top up first.',null,400);
                $stmt = $db->prepare("UPDATE Affluent SET Wallet_Balance=Wallet_Balance-? WHERE Affluent_ID=?");
                $stmt->bind_param('di',$amount,$affluent_id); $stmt->execute(); $stmt->close();
                if ($destitute_id) {
                    $stmt = $db->prepare("UPDATE Destitute SET Raised_Amount=Raised_Amount+? WHERE Kebele_ID=?");
                    $stmt->bind_param('di',$amount,$destitute_id); $stmt->execute(); $stmt->close();
                }
            }

            if ($is_physical && $quantity > 0) {
                $note = "Qty: $quantity $unit | " . $note;
            }
            $txn_ref = 'GL-'.time().rand(100,999);
            $txn_status = $is_physical ? 'pending' : 'completed';
            $stmt = $db->prepare("INSERT INTO WalletTransaction (Affluent_ID,Destitute_ID,Match_ID,Txn_Type,Method,Amount,Reference,Note,Status) VALUES (?,?,?,'donation',?,?,?,?,'$txn_status')");
            $stmt->bind_param('iiisdss',$affluent_id,$destitute_id,$match_id,$method_val,$amount,$txn_ref,$note);
            $stmt->execute(); $stmt->close();

            $aStmt = $db->prepare("SELECT CONCAT(F_name,' ',L_name) AS aname FROM Affluent WHERE Affluent_ID=?");
            $aStmt->bind_param('i',$affluent_id); $aStmt->execute();
            $aRow = $aStmt->get_result()->fetch_assoc(); $aStmt->close();

            $dStmt = $db->prepare("SELECT CONCAT(F_name,' ',L_name) AS dname FROM Destitute WHERE Kebele_ID=?");
            $dStmt->bind_param('i',$destitute_id); $dStmt->execute();
            $dRow = $dStmt->get_result()->fetch_assoc(); $dStmt->close();

            $aname = $aRow['aname'] ?? 'Donor';
            $dname = $dRow['dname'] ?? 'beneficiary';

            if ($is_physical) {
                // Notify Admin
                $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('admin',1,'donation','Physical Donation Sent','{$aname} sent physical aid to {$dname}. Details: {$note}. Ref: {$txn_ref}')");
                // Notify Donor (Affluent)
                $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('affluent',$affluent_id,'donation','Donation Recorded!','Your physical donation to {$dname} has been successfully recorded. Ref: {$txn_ref}')");
            } else {
                // Notify Admin
                $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('admin',1,'donation','Donation Received','{$aname} donated ETB ".number_format($amount,2)." to {$dname}. Ref: {$txn_ref}')");
                // Notify Donor (Affluent)
                $db->query("INSERT INTO Notifications (User_Role,User_ID,Type,Title,Message) VALUES ('affluent',$affluent_id,'donation','Donation Successful!','Your donation of ETB ".number_format($amount,2)." to {$dname} has been processed successfully.')");
            }

            if ($match_id) {
                if ($is_physical) {
                    $db->query("UPDATE Matching SET Status='proposed', Amount=$amount WHERE Match_ID=$match_id");
                } else {
                    $db->query("UPDATE Matching SET Status='completed', Amount=$amount WHERE Match_ID=$match_id");
                }
                
                // Update destitute status to supported if financial
                if (!$is_physical) {
                    $r = $db->query("SELECT Destitute_ID FROM Matching WHERE Match_ID=$match_id");
                    $mrow = $r->fetch_assoc();
                    if ($mrow) {
                        $db->query("UPDATE Destitute SET Status='supported' WHERE Kebele_ID={$mrow['Destitute_ID']}");
                    }
                }
            }
            respond(true,'Donation recorded.',['ref'=>$txn_ref,'new_balance'=>$balance-$amount]);
        } else {
            respond(false,'Unknown action.',null,400);
        }
        break;



    default:
        respond(false,'Method not allowed.',null,405);
}
?>
