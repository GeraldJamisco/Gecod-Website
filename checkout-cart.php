<?php
ob_start();
if (isset($_POST['submitCart'])) {

    include 'config.php';
    include 'includes/header.php';

    $donormail    = $conn->real_escape_string($_POST['donoremail']);
    $donornames   = $conn->real_escape_string($_POST['donorNames']);
    $validTypes   = ['general', 'event', 'child_sponsorship'];
    $donationType = in_array(isset($_POST['donation_type']) ? $_POST['donation_type'] : '', $validTypes) ? $_POST['donation_type'] : 'general';
    $refLabel     = htmlspecialchars(trim(isset($_POST['reference_label']) ? $_POST['reference_label'] : (isset($_POST['childSponsored']) ? $_POST['childSponsored'] : '')));
    $orphanId     = (int)(isset($_POST['orphan_id']) ? $_POST['orphan_id'] : 0);

    if (isset($_POST['customAmount']) && !empty($_POST['customAmount'])) {
        $donationmount = (int)$_POST['customAmount'];
    } else {
        $donationmount = (int)$_POST['amountselected'];
    }

    if ($donationmount < 1) {
        header("Location: index.php");
        exit;
    }
?>

<div class="page-header-orphans">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2>Complete Your Donation</h2>
            </div>
            <div class="col-12">
                <a href="index.php">Home</a> &rsaquo; <a href="#donate-section">Donate</a> &rsaquo; Checkout
            </div>
        </div>
    </div>
</div>

<!-- Checkout Start -->
<div class="single">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="single-content">
                    <h2>You are one step away from making a difference!</h2>
                    <p>Thank you, <strong><?php echo htmlspecialchars($donornames); ?></strong>.
                    Your donation of <strong>$<?php echo $donationmount; ?> USD</strong> will directly
                    support vulnerable children and families in Uganda.</p>

                    <div class="donate-form">
                        <p><i class="fa fa-user"></i> <strong>Name:</strong> <?php echo htmlspecialchars($donornames); ?></p>
                        <p><i class="fa fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($donormail); ?></p>
                        <p><i class="fa fa-dollar-sign"></i> <strong>Amount:</strong> $<?php echo $donationmount; ?> USD</p>
                    </div>

                    <p class="secure-label"><i class="fa fa-lock"></i> Secure payment powered by DPO Group. All major cards accepted.</p>

                    <!-- DPO Pay Button — submits to dpo-create-token.php -->
                    <form action="dpo-create-token.php" method="POST">
                        <input type="hidden" name="donor_name"      value="<?php echo htmlspecialchars($donornames); ?>">
                        <input type="hidden" name="donor_email"     value="<?php echo htmlspecialchars($donormail); ?>">
                        <input type="hidden" name="amount"          value="<?php echo $donationmount; ?>">
                        <input type="hidden" name="donation_type"   value="<?php echo htmlspecialchars($donationType); ?>">
                        <input type="hidden" name="reference_label" value="<?php echo htmlspecialchars($refLabel); ?>">
                        <input type="hidden" name="orphan_id"       value="<?php echo $orphanId; ?>">
                        <button type="submit" class="btn btn-flw btn-block">
                            <i class="fa fa-credit-card"></i> Pay $<?php echo $donationmount; ?> USD Securely
                        </button>
                    </form>

                    <p class="mt-3 text-muted small">
                        A confirmation email will be sent to <?php echo htmlspecialchars($donormail); ?> after your donation is processed.
                        Thank you for supporting GECOD Initiative.
                    </p>
                </div>
            </div>

            <div class="col-md-6">
                <div class="sidebar">
                    <div class="sidebar-widget">
                        <h2 class="widget-title">Donation Summary</h2>
                        <div class="text-widget">
                            <table class="table">
                                <tr><th>Donor</th><td><?php echo htmlspecialchars($donornames); ?></td></tr>
                                <tr><th>Email</th><td><?php echo htmlspecialchars($donormail); ?></td></tr>
                                <tr><th>Amount</th><td><strong>$<?php echo $donationmount; ?> USD</strong></td></tr>
                                <tr><th>Organization</th><td>GECOD Initiative, Uganda</td></tr>
                            </table>
                            <div class="impact-note">
                                <i class="fa fa-heart text-danger"></i>
                                Your generosity directly funds orphan support, health outreach, and girls&rsquo; education programs.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Other waiting kids -->
            <div class="col-lg-12">
                <div class="single-related">
                    <h2>Children Waiting for Support</h2>
                    <div class="owl-carousel related-slider">
                        <?php
                        $bodmembers = $conn->query("SELECT * FROM gecodorphans LIMIT 12");
                        while ($rows = mysqli_fetch_array($bodmembers)) {
                            $ophanid = $rows['orphanid'];
                            $names   = $rows['orphanNames'];
                            $img     = $rows['orphanImage'];
                            echo '<div class="post-item">
                                <div class="post-img">
                                    <img src="img/beneficiaries/'.htmlspecialchars($img).'" alt="'.htmlspecialchars($names).'" />
                                </div>
                                <div class="post-text">
                                    <a href="vieworphandetails.php?orphanid='.intval($ophanid).'">'.htmlspecialchars($names).'</a>
                                    <div class="post-meta">
                                        <p>Location: <span>Uganda</span></p>
                                    </div>
                                </div>
                            </div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Checkout End -->

<?php
    include 'includes/footer.php';

} else {
    header("Location: index.php");
    exit;
}
?>
