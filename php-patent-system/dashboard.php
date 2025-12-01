<?php
require_once 'index.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Get user's patent statistics
try {
    $stmt = $conn->prepare("SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
        FROM patent_applications WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $stats = ['total' => 0, 'approved' => 0, 'under_review' => 0, 'submitted' => 0, 'rejected' => 0];
}

// Get recent patent applications
try {
    $stmt = $conn->prepare("SELECT p.*, COUNT(d.id) as document_count
                          FROM patent_applications p
                          LEFT JOIN documents d ON p.id = d.patent_application_id
                          WHERE p.user_id = ?
                          GROUP BY p.id
                          ORDER BY p.created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_patents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $recent_patents = [];
}

// Get recent notifications
try {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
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
    <title>Dashboard - Agri Patent Registry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --agri-green: #2d5016;
            --agri-light-green: #4a7c59;
            --agri-brown: #8b4513;
            --agri-gold: #daa520;
            --agri-blue: #4682b4;
            --soil-brown: #654321;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f7f3e9 0%, #e8f5e8 50%, #fff8dc 100%);
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23daa520' fill-opacity='0.02'%3E%3Cpath d='M50 50c0-11.046 8.954-20 20-20s20 8.954 20 20-8.954 20-20 20-20-8.954-20-20z'/%3E%3C/g%3E%3C/svg%3E"),
                radial-gradient(circle at 25% 25%, rgba(139, 69, 19, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(74, 124, 89, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .dashboard-header {
            background: linear-gradient(135deg, var(--agri-green) 0%, var(--agri-brown) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .stats-card {
            background: linear-gradient(135deg, var(--agri-green) 0%, var(--agri-light-green) 100%);
            color: white;
            border-radius: 20px;
            border: 3px solid var(--agri-gold);
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(45, 80, 22, 0.2);
        }

        .stats-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 30px rgba(45, 80, 22, 0.3);
        }

        .stats-card i {
            filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.3));
        }

        .patent-card {
            transition: all 0.3s ease;
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }

        .patent-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(45, 80, 22, 0.2);
            border-color: var(--agri-gold);
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .agri-welcome {
            color: var(--agri-green);
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }

        .agri-lead {
            color: var(--agri-brown);
            font-weight: 500;
        }

        .btn-new-patent {
            background: linear-gradient(135deg, var(--agri-gold) 0%, #b8860b 100%);
            border: 2px solid var(--agri-gold);
            color: var(--agri-brown);
            font-weight: 600;
            border-radius: 25px;
            padding: 12px 30px;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-new-patent:hover {
            background: linear-gradient(135deg, #b8860b 0%, var(--agri-gold) 100%);
            border-color: var(--agri-brown);
            color: var(--agri-brown);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(218, 165, 32, 0.4);
        }

        .sidebar-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
        }

        .notification-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 1px solid var(--agri-gold);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            border-color: var(--agri-green);
            box-shadow: 0 2px 8px rgba(45, 80, 22, 0.15);
        }

        .quick-action-btn {
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem 0;
                text-align: center;
            }

            .stats-card {
                margin-bottom: 1rem;
            }

            .btn-new-patent {
                width: 100%;
                margin-top: 1rem;
                padding: 0.75rem 1.5rem;
                font-size: 1rem;
            }

            .patent-card .d-flex {
                flex-direction: column;
                align-items: flex-start !important;
            }

            .patent-card .d-flex .btn-group {
                margin-top: 1rem;
                width: 100%;
            }

            .patent-card .d-flex .btn-group .btn {
                flex: 1;
                margin-right: 0.5rem;
            }

            .patent-card .d-flex .btn-group .btn:last-child {
                margin-right: 0;
            }

            .sidebar-card {
                margin-top: 2rem;
            }

            .notification-item {
                font-size: 0.9rem;
                padding: 0.75rem;
            }

            .quick-action-btn {
                font-size: 0.9rem;
                padding: 0.75rem;
            }
        }

        @media (max-width: 576px) {
            .container {
                padding-left: 15px;
                padding-right: 15px;
            }

            .dashboard-header {
                padding: 1rem 0;
            }

            .dashboard-header h1 {
                font-size: 1.8rem;
            }

            .stats-card {
                margin-bottom: 0.75rem;
            }

            .stats-card h3 {
                font-size: 1.5rem;
            }

            .patent-card .card-title {
                font-size: 1rem;
            }

            .patent-card .card-text {
                font-size: 0.85rem;
            }

            .btn-sm {
                padding: 0.375rem 0.75rem;
                font-size: 0.8rem;
            }

            .list-group-item {
                padding: 1rem 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1><i class="fas fa-tachometer-alt me-3 text-success"></i>Dashboard</h1>
                        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</p>
                    </div>
                    <?php if ($_SESSION['role'] == 'inventor'): ?>
                    <a href="apply.php" class="btn btn-success btn-lg">
                        <i class="fas fa-plus-circle me-2"></i>New Patent Application
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stats-card text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-file-alt fa-2x mb-3"></i>
                        <h3><?php echo $stats['total']; ?></h3>
                        <h6>Total Patents</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x mb-3"></i>
                        <h3><?php echo $stats['approved']; ?></h3>
                        <h6>Approved</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-3"></i>
                        <h3><?php echo $stats['under_review']; ?></h3>
                        <h6>Under Review</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-paper-plane fa-2x mb-3"></i>
                        <h3><?php echo $stats['submitted']; ?></h3>
                        <h6>Submitted</h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Patents -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-file-contract me-2"></i>Recent Patent Applications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_patents) > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recent_patents as $patent): ?>
                                    <div class="list-group-item patent-card">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($patent['title']); ?></h6>
                                            <small class="text-muted"><?php echo date('M d, Y', strtotime($patent['date_submitted'])); ?></small>
                                        </div>
                                        <p class="mb-2 text-muted"><?php echo htmlspecialchars(substr($patent['description'], 0, 100)) . '...'; ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <?php
                                                $status_class = [
                                                    'submitted' => 'bg-secondary',
                                                    'under_review' => 'bg-warning',
                                                    'approved' => 'bg-success',
                                                    'rejected' => 'bg-danger'
                                                ];
                                                $status_icon = [
                                                    'submitted' => 'fas fa-paper-plane',
                                                    'under_review' => 'fas fa-clock',
                                                    'approved' => 'fas fa-check-circle',
                                                    'rejected' => 'fas fa-times-circle'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $status_class[$patent['status']]; ?> status-badge">
                                                    <i class="<?php echo $status_icon[$patent['status']]; ?> me-1"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $patent['status'])); ?>
                                                </span>
                                                <?php if ($patent['patent_registration_number']): ?>
                                                    <span class="badge bg-info ms-2"><?php echo htmlspecialchars($patent['patent_registration_number']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="btn-group">
                                                <a href="patent.php?id=<?php echo $patent['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </a>
                                                <?php if ($patent['status'] == 'rejected'): ?>
                                                    <a href="apply.php?edit=<?php echo $patent['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="fas fa-edit me-1"></i>Resubmit
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="my-patents.php" class="btn btn-outline-primary">
                                    <i class="fas fa-list me-2"></i>View All Patents
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Patent Applications Yet</h5>
                                <p class="text-muted">Start by submitting your first agricultural innovation patent.</p>
                                <?php if ($_SESSION['role'] == 'inventor'): ?>
                                    <a href="apply.php" class="btn btn-success">
                                        <i class="fas fa-plus-circle me-2"></i>Submit Your First Patent
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Notifications -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-bell me-2"></i>Recent Notifications</h6>
                    </div>
                    <div class="card-body">
                        <?php if (count($notifications) > 0): ?>
                            <?php foreach ($notifications as $notification): ?>
                                <div class="alert alert-<?php echo $notification['type']; ?> py-2 small">
                                    <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                                    <p class="mb-0"><?php echo htmlspecialchars(substr($notification['message'], 0, 50)) . '...'; ?></p>
                                    <small class="text-muted"><?php echo date('M d, H:i', strtotime($notification['created_at'])); ?></small>
                                </div>
                            <?php endforeach; ?>
                            <a href="notifications.php" class="btn btn-sm btn-outline-info w-100">
                                <i class="fas fa-bell me-1"></i>View All Notifications
                            </a>
                        <?php else: ?>
                            <p class="text-muted text-center py-3 mb-0">
                                <i class="fas fa-bell-slash fa-2x mb-2"></i><br>
                                No new notifications
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <?php if ($_SESSION['role'] == 'inventor'): ?>
                                <a href="apply.php" class="btn btn-success">
                                    <i class="fas fa-plus-circle me-2"></i>New Patent Application
                                </a>
                            <?php endif; ?>
                            <a href="search.php" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Search Patents
                            </a>
                            <a href="profile.php" class="btn btn-secondary">
                                <i class="fas fa-user me-2"></i>Update Profile
                            </a>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <a href="admin.php" class="btn btn-warning">
                                    <i class="fas fa-cog me-2"></i>Admin Panel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
