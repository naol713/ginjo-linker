<?php
session_start();
require_once '../config/db.php';
require_once '../config/helpers.php';
setCORSHeaders();
$db = getDB();

// Monthly totals for chart
$monthly = $db->query("SELECT Month,Year,Txn_Type,SUM(Amount) AS total,COUNT(*) AS count FROM BankTransaction WHERE Status='completed' GROUP BY Year,Month,Txn_Type ORDER BY Year,Month")->fetch_all(MYSQLI_ASSOC);

// Type breakdown
$types = $db->query("SELECT Txn_Type,SUM(Amount) AS total,COUNT(*) AS count FROM BankTransaction WHERE Status='completed' GROUP BY Txn_Type")->fetch_all(MYSQLI_ASSOC);

// Status breakdown
$statuses = $db->query("SELECT Status,COUNT(*) AS count,SUM(Amount) AS total FROM BankTransaction GROUP BY Status")->fetch_all(MYSQLI_ASSOC);

// Grand total
$grand = $db->query("SELECT SUM(Amount) AS grand_total,COUNT(*) AS txn_count FROM BankTransaction WHERE Status='completed'")->fetch_assoc();

// Recent transactions
$recent = $db->query("SELECT * FROM BankTransaction ORDER BY Created_At DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Month names for labels
$month_names = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$chart_data  = [];
foreach($monthly as $row){
    $label = $month_names[$row['Month']].' '.$row['Year'];
    if(!isset($chart_data[$label])) $chart_data[$label] = ['Finance'=>0,'Health'=>0,'Material'=>0];
    $chart_data[$label][$row['Txn_Type']] = floatval($row['total']);
}

respond(true,'Bank visualization data.',[
    'grand_total'  => $grand,
    'monthly'      => $monthly,
    'chart_labels' => array_keys($chart_data),
    'chart_data'   => $chart_data,
    'by_type'      => $types,
    'by_status'    => $statuses,
    'recent'       => $recent,
]);
?>
