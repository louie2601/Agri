<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'inventor') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$patents = [];
$message = '';

$stmt = $conn->prepare("SELECT pa.id, pa.title, pa.category, pa.status, pa.date_submitted, pa.approved_at, pa.patent_registration_number, (SELECT comments FROM reviews WHERE patent_application_id = pa.id ORDER BY reviewed_at DESC LIMIT 1) as feedback FROM patent_applications pa WHERE pa.user_id = ? ORDER BY pa.date_submitted DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $patents[] = $row;
}
$stmt->close();


$page_title = "Inventor Dashboard";
include 'header.php';
?>

<div class="container mt-4">
    <h2 class="text-success mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
    <p class="lead">This is your dashboard. Here you can view your submitted applications, their status, and notifications.</p>
    
    <div class="d-flex justify-content-center gap-3 mb-4">
        <a href="submit_patent.php" class="btn btn-success">Submit New Application</a>
        <a href="public_search.php" class="btn btn-info">Public Patent Search</a>
        
    </div>

    <h3 class="text-success mt-5 mb-3">Your Submitted Applications</h3>
    <?php if (empty($patents)): ?>
        <div class="alert alert-info" role="alert">
            You have not submitted any patent applications yet.
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($patents as $patent): ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body text-start">
                            <h5 class="card-title text-primary"><?php echo htmlspecialchars($patent['title']); ?> <small class="text-muted">(ID: <?php echo $patent['id']; ?>)</small></h5>
                            <p class="card-text"><strong>Category:</strong> <?php echo htmlspecialchars($patent['category']); ?></p>
                            <p class="card-text">
                                <strong>Status:</strong> 
                                <span class="badge 
                                    <?php 
                                            if (in_array($patent['status'], ['pending','submitted','under_review'])) echo 'bg-warning text-dark';
                                            else if ($patent['status'] == 'approved') echo 'bg-success';
                                            else echo 'bg-danger';
                                        ?>">
                                    <?php echo htmlspecialchars($patent['status']); ?>
                                </span>
                            </p>
                            <p class="card-text"><strong>Submission Date:</strong> <?php echo htmlspecialchars($patent['date_submitted']); ?></p>
                            <?php if ($patent['approved_at']): ?>
                                <p class="card-text"><strong>Approval/Rejection Date:</strong> <?php echo htmlspecialchars($patent['approved_at']); ?></p>
                            <?php endif; ?>
                            <?php if ($patent['patent_registration_number']): ?>
                                <p class="card-text"><strong>Patent Number:</strong> <?php echo htmlspecialchars($patent['patent_registration_number']); ?></p>
                            <?php endif; ?>
                            <?php if ($patent['feedback']): ?>
                                <p class="card-text"><strong>Admin Feedback:</strong><br><?php echo nl2br(htmlspecialchars($patent['feedback'])); ?></p>
                            <?php endif; ?>
                            <a href="view_patent.php?id=<?php echo $patent['id']; ?>" class="btn btn-sm btn-outline-primary mt-2">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>