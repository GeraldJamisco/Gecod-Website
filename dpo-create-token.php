<?php
/**
 * DPO Group — Create Transaction Token
 * Called by checkout-cart.php via POST.
 * Creates a payment token via DPO API then redirects donor to DPO payment page.
 */
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Sanitise incoming POST data
$donorName    = htmlspecialchars(trim(isset($_POST['donor_name'])      ? $_POST['donor_name']      : ''));
$donorEmail   = htmlspecialchars(trim(isset($_POST['donor_email'])     ? $_POST['donor_email']     : ''));
$amount       = round((float)(isset($_POST['amount'])                  ? $_POST['amount']          : 0), 2);
$validTypes   = ['general', 'event', 'child_sponsorship'];
$donationType = in_array(isset($_POST['donation_type']) ? $_POST['donation_type'] : '', $validTypes)
                ? $_POST['donation_type'] : 'general';
$refLabel     = htmlspecialchars(trim(isset($_POST['reference_label']) ? $_POST['reference_label'] : ''));
$orphanId     = (int)(isset($_POST['orphan_id'])                       ? $_POST['orphan_id']       : 0);

if ($amount < 1 || empty($donorEmail)) {
    header("Location: index.php");
    exit;
}

// Unique company reference for this transaction
$companyRef  = 'GECOD-' . strtoupper(substr(md5(uniqid()), 0, 10));
$serviceDate = date('Y/m/d H:i');
$description = 'Donation to GECOD Initiative Uganda';
if (!empty($refLabel)) {
    $description .= ' — ' . $refLabel;
}

// Build createToken XML request
$xml = '<?xml version="1.0" encoding="utf-8"?>
<API3G>
  <CompanyToken>' . DPO_COMPANY_TOKEN . '</CompanyToken>
  <Request>createToken</Request>
  <Transaction>
    <PaymentAmount>' . number_format($amount, 2, '.', '') . '</PaymentAmount>
    <PaymentCurrency>USD</PaymentCurrency>
    <CompanyRef>' . htmlspecialchars($companyRef) . '</CompanyRef>
    <RedirectURL>' . base_url . 'dpo-return.php</RedirectURL>
    <BackURL>' . base_url . 'dpo-return.php</BackURL>
    <CompanyRefUnique>0</CompanyRefUnique>
    <PTL>5</PTL>
    <customerFirstName>' . $donorName . '</customerFirstName>
    <customerEmail>' . $donorEmail . '</customerEmail>
  </Transaction>
  <Services>
    <Service>
      <ServiceType>' . DPO_SERVICE_TYPE . '</ServiceType>
      <ServiceDescription>' . htmlspecialchars($description) . '</ServiceDescription>
      <ServiceDate>' . $serviceDate . '</ServiceDate>
    </Service>
  </Services>
</API3G>';

// POST to DPO API
$response = '';
if (function_exists('curl_init')) {
    $ch = curl_init(DPO_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $xml,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/xml'],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
}

if (empty($response)) {
    // API unreachable
    header("Location: dpo-return.php?error=api_unreachable");
    exit;
}

// Parse XML response
$xml_resp = simplexml_load_string($response);
if (!$xml_resp) {
    header("Location: dpo-return.php?error=bad_response");
    exit;
}

$resultCode  = (string)$xml_resp->Result;
$resultDesc  = (string)$xml_resp->ResultExplanation;
$transToken  = (string)$xml_resp->TransToken;

if ($resultCode !== '000' || empty($transToken)) {
    // Token creation failed — log and redirect with error
    error_log("DPO createToken failed: [{$resultCode}] {$resultDesc}");
    header("Location: dpo-return.php?error=" . urlencode($resultDesc));
    exit;
}

// Store donation details in session so dpo-return.php can save them to DB after verification
session_start();
$_SESSION['dpo_pending'] = [
    'trans_token'    => $transToken,
    'company_ref'    => $companyRef,
    'donor_name'     => $donorName,
    'donor_email'    => $donorEmail,
    'amount'         => $amount,
    'donation_type'  => $donationType,
    'reference_label'=> $refLabel,
    'orphan_id'      => $orphanId,
];

// Redirect donor to DPO payment page
header("Location: " . DPO_PAY_URL . "?ID=" . urlencode($transToken));
exit;
?>
