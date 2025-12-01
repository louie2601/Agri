<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = '';

// Handle application status update and feedback
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $patent_id = $_POST['patent_id'];
    $action = $_POST['action'];
    $feedback_comment = $_POST['feedback_comment']; // Renamed to avoid conflict with column name
    $current_date = date('Y-m-d H:i:s');
    $admin_id = $_SESSION['user_id'];

    $patent_registration_number = null;
    if ($action == 'approved') {
        // Generate a unique patent number (simple example)
        $patent_registration_number = 'AGRI-' . uniqid();
    }

    // Update patent application status
    $stmt = $conn->prepare("UPDATE patent_applications SET status = ?, approved_at = ?, patent_registration_number = ? WHERE id = ?");
    $stmt->bind_param("sssi", $action, $current_date, $patent_registration_number, $patent_id);

    if ($stmt->execute()) {
        $message = "Application ID " . $patent_id . " " . $action . " successfully.";
        
        // Insert/Update review (feedback)
        // Check if a review by this admin for this patent already exists
        $review_check_stmt = $conn->prepare("SELECT id FROM reviews WHERE patent_application_id = ? AND admin_id = ?");
        $review_check_stmt->bind_param("ii", $patent_id, $admin_id);
        $review_check_stmt->execute();
        $review_check_stmt->store_result();

        if ($review_check_stmt->num_rows > 0) {
            // Update existing review
            $update_review_stmt = $conn->prepare("UPDATE reviews SET status = ?, comments = ?, reviewed_at = ? WHERE patent_application_id = ? AND admin_id = ?");
            $update_review_stmt->bind_param("ssiii", $action, $feedback_comment, $current_date, $patent_id, $admin_id);
            $update_review_stmt->execute();
            $update_review_stmt->close();
        } else {
            // Insert new review
            $insert_review_stmt = $conn->prepare("INSERT INTO reviews (patent_application_id, admin_id, status, comments, reviewed_at) VALUES (?, ?, ?, ?, ?)");
            $insert_review_stmt->bind_param("iisss", $patent_id, $admin_id, $action, $feedback_comment, $current_date);
            $insert_review_stmt->execute();
            $insert_review_stmt->close();
        }
        $review_check_stmt->close();

        // Send notification to inventor
        $get_user_id_stmt = $conn->prepare("SELECT user_id, title FROM patent_applications WHERE id = ?");
        $get_user_id_stmt->bind_param("i", $patent_id);
        $get_user_id_stmt->execute();
        $get_user_id_result = $get_user_id_stmt->get_result();
        $patent_data = $get_user_id_result->fetch_assoc();
        $inventor_id = $patent_data['user_id'];
        $patent_title = $patent_data['title'];
        $get_user_id_stmt->close();

        $notification_title = "Patent Application Update";
        $notification_message = "Your patent application for '" . htmlspecialchars($patent_title) . "' has been " . $action . ".";
        if (!empty($feedback_comment)) {
            $notification_message .= " Feedback: " . htmlspecialchars($feedback_comment);
        }
        $notification_type = ($action == 'approved') ? 'success' : 'error';
        $notification_link = "view_patent.php?id=" . $patent_id;

        $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
        $notification_stmt->bind_param("issss", $inventor_id, $notification_title, $notification_message, $notification_type, $notification_link);
        $notification_stmt->execute();
        $notification_stmt->close();
    } else {
        $message = "Error updating application: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all patent applications with latest feedback
$patents = [];
$sql = "SELECT pa.*, u.name as inventor_name, 
               (SELECT comments FROM reviews r WHERE r.patent_application_id = pa.id ORDER BY r.reviewed_at DESC LIMIT 1) as latest_feedback
        FROM patent_applications pa 
        JOIN users u ON pa.user_id = u.id 
        ORDER BY pa.date_submitted DESC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $patents[] = $row;
    }
} else {
    $message = "Error fetching patents: " . $conn->error;
}


$page_title = "Manage Applications";
include 'header.php';
?>

<div class="container mt-4">
    
    <h2 class="text-success mb-4">Manage Patent Applications</h2>
    <?php if ($message): ?>
        <div class="alert alert-<?php echo (strpos($message, 'Error') !== false) ? 'danger' : 'success'; ?>" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($patents)): ?>
        <div class="alert alert-info" role="alert">
            No patent applications to manage.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Inventor</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Submission Date</th>
                        <th>Patent No.</th>
                        <th>Files</th>
                        <th>Feedback & Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patents as $patent): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($patent['id']); ?></td>
                            <td><?php echo htmlspecialchars($patent['title']); ?></td>
                            <td><?php echo htmlspecialchars($patent['inventor_name']); ?></td>
                            <td><?php echo htmlspecialchars($patent['category']); ?></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        if ($patent['status'] == 'pending') echo 'bg-warning text-dark';
                                        else if ($patent['status'] == 'approved') echo 'bg-success';
                                        else echo 'bg-danger';
                                    ?>">
                                    <?php echo htmlspecialchars($patent['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($patent['date_submitted']); ?></td>
                            <td><?php echo htmlspecialchars($patent['patent_registration_number'] ?: 'N/A'); ?></td>
                            <td>
                                <?php
                                $file_stmt = $conn->prepare("SELECT file_path FROM documents WHERE patent_application_id = ?");
                                $file_stmt->bind_param("i", $patent['id']);
                                $file_stmt->execute();
                                $file_result = $file_stmt->get_result();
                                if ($file_result && $file_result->num_rows > 0) {
                                    echo "<ul class='list-unstyled'>"; // Using list-unstyled for cleaner look in table
                                    while ($file = $file_result->fetch_assoc()) {
                                        echo "<li><a href='" . htmlspecialchars($file['file_path']) . "' target='_blank'>" . basename($file['file_path']) . "</a></li>";
                                    }
                                    echo "</ul>";
                                } else {
                                    echo "No files";
                                }
                                $file_stmt->close();
                                ?>
                            </td>
                            <td>
                                <form action="manage_applications.php" method="POST">
                                    <input type="hidden" name="patent_id" value="<?php echo $patent['id']; ?>">
                                    <div class="mb-2">
                                        <textarea name="feedback_comment" class="form-control form-control-sm" rows="2" placeholder="Feedback"><?php echo htmlspecialchars($patent['latest_feedback']); ?></textarea>
                                    </div>
                                    <div class="d-flex flex-column gap-1">
                                        <button type="submit" name="action" value="approved" class="btn btn-success btn-sm">Approve</button>
                                        <button type="submit" name="action" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                                        <button type="submit" name="action" value="pending" class="btn btn-warning btn-sm text-dark">Pending</button>
                                        <a href="view_patent.php?id=<?php echo $patent['id']; ?>" class="btn btn-info btn-sm">View</a>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    
</div>

<?php include 'footer.php'; ?>
<?php $conn->close(); ?>