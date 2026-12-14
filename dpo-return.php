<?php
/**
 * DPO Group — Payment Return / Verification
 * DPO redirects the donor here after payment (success or failure).
 * Verifies the transaction with DPO API then saves to DB and shows result.
 */
include 'config.php';
session_start();

$pageTitle = 'Donation Result | GECOD Initiative Uganda';
include 'includes/header.php';

// --- Handle error redirects from dpo-create-token.php ---
if (isset($_GET['error'])) {
    $errMsg = htmlspecialchars($_GET['error']);
    echo '<div class="container" style="padding:60px 15px; text-align:center;">
        <i class="fa fa-exclamation-circle" style="font-size:3rem;color:#e74c3c;display:block;margin-bottom:16px;"></i>
        <h3>Payment Could Not Be Initiated</h3>
        <p class="text-muted">Sorry, we could not connect to the payment system. Please try again.<br>
        <small>Error: ' . $errMsg . '</small></p>
        <a href="index.php#donate-section" class="btn btn-custom mt-3">Try Again</a>
    </div>';
    include 'includes/footer.php';
    exit;
}

// --- Retrieve pending donation from session ---
$pending = isset($_SESSION['dpo_pending']) ? $_SESSION['dpo_pending'] : [];
$transToken = isset($_GET['TransactionToken']) ? trim($_GET['TransactionToken'])
            : (isset($pending['trans_token'])  ? $pending['trans_token'] : '');

if (empty($transToken)) {
    echo '<div class="container" style="padding:60px 15px; text-align:center;">
        <h3>No Transaction Found</h3>
        <p class="text-muted">We could not find a transaction to verify.</p>
        <a href="index.php" class="btn btn-custom mt-3">Return Home</a>
    </div>';
    include 'includes/footer.php';
    exit;
}

// --- Verify the transaction with DPO API ---
$verifyXml = '<?xml version="1.0" encoding="utf-8"?>
<API3G>
  <CompanyToken>' . DPO_COMPANY_TOKEN . '</CompanyToken>
  <Request>verifyToken</Request>
  <TransactionToken>' . htmlspecialchars($transToken) . '</TransactionToken>
</API3G>';

$verifyResponse = '';
if (function_exists('curl_init')) {
    $ch = curl_init(DPO_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $verifyXml,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/xml'],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $verifyResponse = curl_exec($ch);
    curl_close($ch);
}

$verified    = false;
$resultCode  = '';
$resultDesc  = '';
$dpoTxnRef   = isset($_GET['TransID']) ? htmlspecialchars($_GET['TransID']) : '';

if (!empty($verifyResponse)) {
    $xml = simplexml_load_string($verifyResponse);
    if ($xml) {
        $resultCode = (string)$xml->Result;
        $resultDesc = (string)$xml->ResultExplanation;
        // DPO result code 000 = approved
        if ($resultCode === '000') {
            $verified = true;
        }
    }
}

// --- If verified, save to DB ---
if ($verified && !empty($pending)) {
    $donorName    = isset($pending['donor_name'])      ? $pending['donor_name']      : '';
    $donorEmail   = isset($pending['donor_email'])     ? $pending['donor_email']     : '';
    $amount       = isset($pending['amount'])          ? (float)$pending['amount']   : 0;
    $donationType = isset($pending['donation_type'])   ? $pending['donation_type']   : 'general';
    $refLabel     = isset($pending['reference_label']) ? $pending['reference_label'] : '';
    $orphanId     = isset($pending['orphan_id'])       ? (int)$pending['orphan_id']  : 0;
    $txnId        = !empty($dpoTxnRef) ? $dpoTxnRef : $transToken;

    // Insert into donations table
    $stmt = $conn->prepare("INSERT INTO donations
        (donor_name, donor_email, amount, currency, donation_type, reference_label, paypal_txn_id, paypal_status, donated_at)
        VALUES (?, ?, ?, 'USD', ?, ?, ?, 'COMPLETED', NOW())");
    $stmt->bind_param("ssdsss", $donorName, $donorEmail, $amount, $donationType, $refLabel, $txnId);
    $stmt->execute();

    // If child sponsorship, also record in paypalsponsors
    if ($donationType === 'child_sponsorship' && $orphanId > 0) {
        $stmt2 = $conn->prepare("INSERT INTO paypalsponsors
            (orphanid, donor_name, amountSponsored, currency, payment_id, paymentDate)
            VALUES (?, ?, ?, 'USD', ?, NOW())");
        $stmt2->bind_param("isds", $orphanId, $donorName, $amount, $txnId);
        $stmt2->execute();
    }

    // Clear the session
    unset($_SESSION['dpo_pending']);
}

// --- Display result to donor ---
if ($verified):
    $displayName   = !empty($pending['donor_name'])  ? htmlspecialchars($pending['donor_name'])  : 'Donor';
    $displayAmount = !empty($pending['amount'])       ? htmlspecialchars($pending['amount'])      : '';
    $displayEmail  = !empty($pending['donor_email'])  ? htmlspecialchars($pending['donor_email']) : '';
?>

<div class="container" style="padding:60px 15px; text-align:center; max-width:640px; margin:0 auto;">
    <div class="donation-success" style="padding:40px;">
        <i class="fa fa-check-circle" style="font-size:4rem; color:#27ae60; display:block; margin-bottom:20px;"></i>
        <h2>Thank You, <?php echo $displayName; ?>!</h2>
        <p>Your donation of <strong>$<?php echo $displayAmount; ?> USD</strong> has been successfully received by GECOD Initiative.</p>
        <?php if (!empty($dpoTxnRef)): ?>
        <p class="text-muted small">Transaction Reference: <strong><?php echo $dpoTxnRef; ?></strong></p>
        <?php endif; ?>
        <?php if (!empty($displayEmail)): ?>
        <p class="text-muted">A confirmation will be sent to <strong><?php echo $displayEmail; ?></strong>.</p>
        <?php endif; ?>
        <p style="margin-top:20px;">Your generosity directly funds orphan support, health outreach, and girls&rsquo; education across Uganda.</p>
        <a href="index.php" class="btn btn-custom" style="margin-top:20px;">Return to Home</a>
        <a href="Orphans.php" class="btn btn-custom" style="margin-top:20px; margin-left:10px;">Meet the Children</a>
    </div>
</div>

<?php else: ?>

<div class="container" style="padding:60px 15px; text-align:center; max-width:600px; margin:0 auto;">
    <div class="donation-error" style="padding:40px;">
        <i class="fa fa-times-circle" style="font-size:4rem; color:#e74c3c; display:block; margin-bottom:20px;"></i>
        <h2>Payment Was Not Completed</h2>
        <p>Your donation could not be processed. No money has been charged.</p>
        <?php if (!empty($resultDesc)): ?>
        <p class="text-muted small">Reason: <?php echo htmlspecialchars($resultDesc); ?></p>
        <?php endif; ?>
        <p>Please try again or contact us at <a href="mailto:info@gecodinitiative.org">info@gecodinitiative.org</a> if the issue persists.</p>
        <a href="index.php#donate-section" class="btn btn-custom" style="margin-top:20px;">Try Again</a>
    </div>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
