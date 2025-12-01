<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'public') {
    header("Location: login.php");
    exit();
}

$total_approved_patents = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM patent_applications WHERE status = 'approved'");
if ($result) {
    $total_approved_patents = $result->fetch_assoc()['count'];
}

$page_title = "Public Dashboard";
include 'header.php';
?>

<div class="container mt-4">
    <h2 class="text-success mb-4">Welcome, <?php echo isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : ''; ?>!</h2>
    <p class="lead">This is your public dashboard. Here you can search for patents and view public information.</p>

    <div class="row text-center mb-4 justify-content-center">
        <div class="col-md-4 col-sm-6 mb-3">
            <div class="card bg-success text-white shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Total Approved Patents</h5>
                    <p class="card-text fs-3"><?php echo $total_approved_patents; ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-center gap-3 mb-4">
        <a href="public_search.php" class="btn btn-info">Public Patent Search</a>
    </div>

</div>

<?php include 'footer.php'; ?>
