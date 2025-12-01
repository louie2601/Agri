<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'inventor') {
    header("Location: login.php");
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $declaration = isset($_POST['declaration']) ? 1 : 0;

    if (!$declaration) {
        $message = "You must agree to the declaration of originality.";
    } else {
        // Insert patent application into the database
        $stmt = $conn->prepare("INSERT INTO patent_applications (user_id, title, description, category) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $title, $description, $category);

        if ($stmt->execute()) {
            $patent_id = $stmt->insert_id;
            $stmt->close();

            // Handle file uploads
            if (isset($_FILES['supporting_files']) && count($_FILES['supporting_files']['name']) > 0) {
                $upload_dir = 'uploads/patents/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                foreach ($_FILES['supporting_files']['name'] as $key => $name) {
                    $file_tmp_name = $_FILES['supporting_files']['tmp_name'][$key];
                    $file_error = $_FILES['supporting_files']['error'][$key];

                    if ($file_error === UPLOAD_ERR_OK) {
                        $file_ext = pathinfo($name, PATHINFO_EXTENSION);
                        $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                        $file_path = $upload_dir . $new_file_name;

                        if (move_uploaded_file($file_tmp_name, $file_path)) {
                            $original_name = $_FILES['supporting_files']['name'][$key];
                            $file_type = $_FILES['supporting_files']['type'][$key];
                            $file_size = $_FILES['supporting_files']['size'][$key];

                            $file_stmt = $conn->prepare("INSERT INTO documents (patent_application_id, filename, original_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                            $file_stmt->bind_param("issssi", $patent_id, $new_file_name, $original_name, $file_path, $file_type, $file_size);
                            $file_stmt->execute();
                            $file_stmt->close();
                        } else {
                            $message .= "Failed to upload file: " . htmlspecialchars($name) . "<br>";
                        }
                    } else {
                        $message .= "Error uploading file " . htmlspecialchars($name) . ": " . $file_error . "<br>";
                    }
                }
            }
            $message = "Patent application submitted successfully! Your application ID is: " . $patent_id;

            // Notify all admins about the new submission
            $admin_users_stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
            $admin_users_stmt->execute();
            $admin_users_result = $admin_users_stmt->get_result();
            $admin_users = $admin_users_result->fetch_all(MYSQLI_ASSOC);
            $admin_users_stmt->close();

            $notification_title = "New Patent Submission";
            $notification_message = "A new patent application with title '" . htmlspecialchars($title) . "' has been submitted and requires review.";
            $notification_type = "info";
            $notification_link = "view_patent.php?id=" . $patent_id;

            $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
            foreach ($admin_users as $admin) {
                $notification_stmt->bind_param("issss", $admin['id'], $notification_title, $notification_message, $notification_type, $notification_link);
                $notification_stmt->execute();
            }
            $notification_stmt->close();
        } else {
            $message = "Error submitting patent application: " . $stmt->error;
        }
    }
}


$page_title = "Submit New Application";
include 'header.php';
?>

<div class="container mt-4">
    <div class="card p-4 shadow-lg">
        <h2 class="card-title text-success mb-4">Submit New Patent Application</h2>
        <?php if ($message): ?>
            <div class="alert alert-<?php echo (strpos($message, 'Error') !== false || strpos($message, 'Failed') !== false) ? 'danger' : 'success'; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <form action="submit_patent.php" method="POST" enctype="multipart/form-data">
            <div class="mb-3 text-start">
                <label for="title" class="form-label">Invention Title:</label>
                <input type="text" id="title" name="title" class="form-control" required>
            </div>

            <div class="mb-3 text-start">
                <label for="description" class="form-label">Description / Abstract:</label>
                <textarea id="description" name="description" rows="10" class="form-control" required></textarea>
            </div>

            <div class="mb-3 text-start">
                <label for="category" class="form-label">Category:</label>
                <select id="category" name="category" class="form-select" required>
                    <option value="">Select Category</option>
                    <option value="Crop Variety">Crop Variety</option>
                    <option value="Machinery">Machinery</option>
                    <option value="Fertilizer">Fertilizer</option>
                    <option value="Technology">Technology</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="mb-3 text-start">
                <label for="supporting_files" class="form-label">Upload Supporting Files (PDF, images, etc.):</label>
                <input type="file" id="supporting_files" name="supporting_files[]" class="form-control" multiple>
            </div>

            <div class="form-check mb-3 text-start">
                <input type="checkbox" class="form-check-input" id="declaration" name="declaration" value="1" required>
                <label class="form-check-label" for="declaration">I declare that this application is original and I consent to its review.</label>
            </div>
            
            <button type="submit" class="btn btn-success w-100">Submit Application</button>
        </form>
        <p class="mt-3"><a href="inventor_dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a></p>
    </div>
</div>

<?php include 'footer.php'; ?>