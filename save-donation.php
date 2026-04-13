<?php
header('Content-Type: application/json');
include 'config.php';
mysqli_report(MYSQLI_REPORT_OFF);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']); exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'No data']); exit;
}

$donorName  = isset($data['donor_name'])      ? trim($data['donor_name'])      : '';
$donorEmail = isset($data['donor_email'])     ? trim($data['donor_email'])     : '';
$amount     = round((float)(isset($data['amount']) ? $data['amount'] : 0), 2);
$txnId      = isset($data['txn_id'])          ? trim($data['txn_id'])          : '';
$status     = isset($data['status'])          ? trim($data['status'])          : 'COMPLETED';
$refLabel   = isset($data['reference_label']) ? trim($data['reference_label']) : '';
$validTypes = ['general', 'event', 'child_sponsorship'];
$type       = in_array(isset($data['type']) ? $data['type'] : '', $validTypes) ? $data['type'] : 'general';

if ($amount <= 0 || empty($txnId)) {
    echo json_encode(['success' => false, 'error' => 'Invalid amount or transaction']); exit;
}

// Insert into unified donations table
$stmt = $conn->prepare("INSERT INTO donations
    (donor_name, donor_email, amount, currency, donation_type, reference_label, paypal_txn_id, paypal_status, donated_at)
    VALUES (?, ?, ?, 'USD', ?, ?, ?, ?, NOW())");
$stmt->bind_param("ssdssss", $donorName, $donorEmail, $amount, $type, $refLabel, $txnId, $status);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'error' => 'Failed to record donation']); exit;
}

// If child sponsorship, also record in paypalsponsors for existing audit
if ($type === 'child_sponsorship' && !empty($data['orphan_id'])) {
    $orphanId = (int)$data['orphan_id'];
    $stmt2 = $conn->prepare("INSERT INTO paypalsponsors
        (orphanid, donor_name, amountSponsored, currency, payment_id, paymentDate)
        VALUES (?, ?, ?, 'USD', ?, NOW())");
    $stmt2->bind_param("isds", $orphanId, $donorName, $amount, $txnId);
    $stmt2->execute();
}

echo json_encode(['success' => true]);
?>
