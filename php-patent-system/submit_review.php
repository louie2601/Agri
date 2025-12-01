<?php
session_start();
require_once 'database.php';

// Log file
$log_file = 'review_submission.log';

// Function to log messages
function log_message($message) {
    global $log_file;
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, $log_file);
}

log_message("Review submission script started.");

if (!isset($_SESSION['user_id'])) {
    log_message("User not logged in. Redirecting to login.php.");
    header("Location: login.php");
    exit();
}

log_message("User ID from session: " . $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    log_message("POST request received.");
    $patent_id = $_POST['patent_id'] ?? null;
    $user_id = $_POST['user_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $comment = $_POST['comment'] ?? null;

    log_message("Patent ID: $patent_id, User ID: $user_id, Rating: $rating");

    // Validate input
    if (!$patent_id || !$user_id || !$rating || $rating < 1 || $rating > 5) {
        log_message("Invalid input. Redirecting back to patent view.");
        $_SESSION['message'] = "Invalid review submission. Please provide a rating between 1 and 5.";
        $_SESSION['message_type'] = "error";
        header("Location: view_patent.php?id=" . $patent_id);
        exit();
    }

    // Check if user exists
    $stmt_user_check = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt_user_check->bind_param("i", $user_id);
    $stmt_user_check->execute();
    $stmt_user_check->store_result();

    if ($stmt_user_check->num_rows == 0) {
        log_message("User with ID $user_id not found in the users table.");
        $_SESSION['message'] = "Your user account could not be found. Please log out and log back in.";
        $_SESSION['message_type'] = "error";
        header("Location: view_patent.php?id=" . $patent_id);
        exit();
    }
    $stmt_user_check->close();

    // Check if user has already reviewed this patent
    $stmt_check = $conn->prepare("SELECT id FROM patent_reviews WHERE patent_id = ? AND user_id = ?");
    $stmt_check->bind_param("ii", $patent_id, $user_id);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        log_message("User has already reviewed this patent.");
        $_SESSION['message'] = "You have already submitted a review for this patent.";
        $_SESSION['message_type'] = "warning";
        header("Location: view_patent.php?id=" . $patent_id);
        exit();
    }
    $stmt_check->close();

    // Insert the new review
    log_message("Preparing to insert new review.");
    $stmt_insert = $conn->prepare("INSERT INTO patent_reviews (patent_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt_insert->bind_param("iiis", $patent_id, $user_id, $rating, $comment);

    if ($stmt_insert->execute()) {
        log_message("Review inserted successfully.");
        $_SESSION['message'] = "Your review has been submitted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        log_message("Error inserting review: " . $conn->error);
        $_SESSION['message'] = "Error submitting your review: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    $stmt_insert->close();
    $conn->close();

    log_message("Redirecting back to patent view.");
    header("Location: view_patent.php?id=" . $patent_id);
    exit();

} else {
    log_message("Invalid request method.");
    $_SESSION['message'] = "Invalid request method.";
    $_SESSION['message_type'] = "error";
    header("Location: index.php"); // Redirect to a safe page
    exit();
}
?>