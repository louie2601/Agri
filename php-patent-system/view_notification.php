<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$notification_id = $_GET['id'] ?? null;
$notification = null;

if ($notification_id) {
    $user_id = $_SESSION['user_id'];

    // Fetch notification details
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notification = $result->fetch_assoc();
    $stmt->close();

    if ($notification) {
        // Mark the notification as read
        $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        $update_stmt->bind_param("i", $notification_id);
        $update_stmt->execute();
        $update_stmt->close();

        // Redirect to the notification's link if it exists
        if (!empty($notification['link'])) {
            header("Location: " . $notification['link']);
            exit();
        }
    }
}

$page_title = "View Notification";
include 'header.php';
?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Notification Details</h5>
        </div>
        <div class="card-body">
            <?php if ($notification): ?>
                <h5><?php echo htmlspecialchars($notification['title']); ?></h5>
                <p><?php echo htmlspecialchars($notification['message']); ?></p>
                <small class="text-muted"><?php echo date('F d, Y, h:i A', strtotime($notification['created_at'])); ?></small>
            <?php else: ?>
                <p class="text-center text-muted">Notification not found.</p>
            <?php endif; ?>
        </div>
        <div class="card-footer">
            <a href="notifications.php" class="btn btn-primary">Back to All Notifications</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<?php $conn->close(); ?>
