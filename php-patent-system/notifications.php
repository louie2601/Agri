<?php
require_once 'index.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Mark notifications as read when viewing
try {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
} catch(PDOException $e) {
    // Continue even if update fails
}

// Get user notifications
try {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $notifications = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Notifications - Agri Patent Registry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --agri-green: #2d5016;
            --agri-light-green: #4a7c59;
            --agri-brown: #8b4513;
            --agri-gold: #daa520;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f7f3e9 0%, #e8f5e8 50%, #fff8dc 100%);
            min-height: 100vh;
        }

        .notifications-header {
            background: linear-gradient(135deg, var(--agri-blue) 0%, var(--agri-green) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .notification-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .notification-card:hover {
            border-color: var(--agri-gold);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(45, 80, 22, 0.15);
        }

        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .notification-unread {
            border-left: 4px solid var(--agri-gold);
            background: linear-gradient(135deg, rgba(218, 165, 32, 0.1), rgba(45, 80, 22, 0.05));
        }

        .notification-read {
            border-left: 4px solid var(--agri-green);
            opacity: 0.8;
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: var(--agri-gold);
            color: white;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--agri-brown);
        }

        .empty-state i {
            color: var(--agri-gold);
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="notifications-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-bell me-3"></i>My Notifications</h1>
                    <p class="mb-0">Stay updated with your patent applications and system notifications</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-lg-0">
                    <a href="dashboard.php" class="btn back-btn">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-12">
                <?php if (count($notifications) > 0): ?>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="agri-title">
                            <i class="fas fa-inbox me-2"></i>
                            All Notifications (<?php echo count($notifications); ?>)
                        </h3>
                        <div class="notification-legend">
                            <small class="text-muted">
                                <span style="color: var(--agri-gold);">━━</span> Unread
                                <span style="color: var(--agri-green);">━━</span> Read
                            </small>
                        </div>
                    </div>

                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-card <?php echo $notification['is_read'] ? 'notification-read' : 'notification-unread'; ?>">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-2 text-center">
                                        <div class="notification-icon <?php
                                            switch($notification['type']) {
                                                case 'success':
                                                    echo 'bg-success';
                                                    break;
                                                case 'warning':
                                                    echo 'bg-warning';
                                                    break;
                                                case 'error':
                                                    echo 'bg-danger';
                                                    break;
                                                default:
                                                    echo 'bg-info';
                                            }
                                        ?>">
                                            <i class="fas fa-<?php
                                                switch($notification['type']) {
                                                    case 'success':
                                                        echo 'check-circle text-white';
                                                        break;
                                                    case 'warning':
                                                        echo 'exclamation-triangle text-dark';
                                                        break;
                                                    case 'error':
                                                        echo 'times-circle text-white';
                                                        break;
                                                    default:
                                                        echo 'info-circle text-white';
                                                }
                                            ?>"></i>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <h6 class="mb-1" style="color: var(--agri-brown);">
                                            <?php echo htmlspecialchars($notification['title']); ?>
                                        </h6>
                                        <p class="mb-1" style="color: var(--agri-brown);">
                                            <?php echo htmlspecialchars($notification['message']); ?>
                                        </p>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('F d, Y \a\t H:i', strtotime($notification['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <span class="badge <?php echo $notification['is_read'] ? 'bg-secondary' : 'bg-success'; ?>">
                                            <?php echo $notification['is_read'] ? 'Read' : 'New'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash fa-4x mb-4"></i>
                        <h3>No Notifications Yet</h3>
                        <p class="lead">You're all caught up! Check back later for updates on your patent applications.</p>
                        <a href="dashboard.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
