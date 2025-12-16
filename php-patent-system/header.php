<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Agricultural Patent & IP Registry System'; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Custom CSS (for overrides or additional styles) -->
    <link rel="stylesheet" href="style.css">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .slideshow-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        .slideshow-background img {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: translate(-50%, -50%);
            opacity: 0;
            animation: crossfade 24s infinite;
        }
        .slideshow-background img:nth-child(1) { animation-delay: 0s; }
        .slideshow-background img:nth-child(2) { animation-delay: 6s; }
        .slideshow-background img:nth-child(3) { animation-delay: 12s; }
        .slideshow-background img:nth-child(4) { animation-delay: 18s; }
        @keyframes crossfade {
            0%, 25%, 100% { opacity: 0; }
            5%, 20% { opacity: 1; }
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: -1;
        }
    </style>
</head>
<body>
    <?php
    $unread_notifications = [];
    $notification_count = 0;
    $temp_conn = null;

    if (isset($_SESSION['user_id'])) {
        // Check if $conn is already available and open
        if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_error) {
            // If not, establish a temporary connection
            require_once 'database.php'; // Ensure get_db_connection is available
            $temp_conn = get_db_connection();
            $db_to_use = $temp_conn;
        } else {
            $db_to_use = $conn;
        }

        if ($db_to_use) {
            $user_id = $_SESSION['user_id'];
            $notifications_stmt = $db_to_use->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
            $notifications_stmt->bind_param("i", $user_id);
            $notifications_stmt->execute();
            $notifications_result = $notifications_stmt->get_result();
            $unread_notifications = $notifications_result->fetch_all(MYSQLI_ASSOC);
            $notification_count = count($unread_notifications);
            $notifications_stmt->close();
        }

        // Close temporary connection if it was opened
        if ($temp_conn) {
            $temp_conn->close();
        }
    }
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">Agricultural Patent & IP Registry System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin_dashboard.php">Admin Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="manage_applications.php">Manage Applications</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="manage_users.php">Manage Users</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="patent_analytics.php">Analytics</a>
                            </li>
                        <?php elseif ($_SESSION['role'] == 'inventor'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="inventor_dashboard.php">Inventor Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="submit_patent.php">Submit Patent</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="public_dashboard.php">Public Dashboard</a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item dropdown">
                            <a class="nav-link" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <?php if ($notification_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?php echo $notification_count; ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <?php if ($notification_count > 0): ?>
                                    <?php foreach ($unread_notifications as $notification): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo htmlspecialchars($notification['link'] ?? 'view_notification.php?id=' . $notification['id']); ?>">
                                                <strong><?php echo htmlspecialchars($notification['title']); ?></strong><br>
                                                <small><?php echo htmlspecialchars(substr($notification['message'], 0, 50)) . '...'; ?></small>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-center" href="notifications.php">View All</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="#">No new notifications</a></li>
                                <?php endif; ?>
                            </ul>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="public_search.php">Public Search</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="flex-grow-1 d-flex justify-content-center align-items-center">
