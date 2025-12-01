<?php
require_once 'index.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle patent review actions
if (isset($_POST['action']) && isset($_POST['patent_id'])) {
    $action = $_POST['action'];
    $patent_id = (int)$_POST['patent_id'];
    $comments = sanitize($_POST['comments'] ?? '');

    try {
        if ($action === 'approve') {
            // Approve patent
            $stmt = $conn->prepare("UPDATE patent_applications SET status = 'approved', approved_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$patent_id]);

            // Add review record
            $stmt = $conn->prepare("INSERT INTO reviews (patent_application_id, admin_id, status, comments) VALUES (?, ?, 'approved', ?)");
            $stmt->execute([$patent_id, $_SESSION['user_id'], $comments]);

            // Notify inventor
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type)
                                   SELECT user_id, 'Patent Approved', ?, 'success'
                                   FROM patent_applications WHERE id = ?");
            $stmt->execute(['Congratulations! Your patent application has been approved.', $patent_id]);

            $success = 'Patent application approved successfully!';

        } elseif ($action === 'reject') {
            // Reject patent
            $stmt = $conn->prepare("UPDATE patent_applications SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$patent_id]);

            // Add review record
            $stmt = $conn->prepare("INSERT INTO reviews (patent_application_id, admin_id, status, comments) VALUES (?, ?, 'rejected', ?)");
            $stmt->execute([$patent_id, $_SESSION['user_id'], $comments]);

            // Notify inventor
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type)
                                   SELECT user_id, 'Patent Rejected', ?, 'error'
                                   FROM patent_applications WHERE id = ?");
            $stmt->execute(['Your patent application has been rejected. Reason: ' . $comments, $patent_id]);

            $success = 'Patent application rejected.';
        }

        // Log admin action
        $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address) VALUES (?, ?, 'patent_applications', ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], 'REVIEW_' . strtoupper($action), $patent_id, json_encode(['status' => $action === 'approve' ? 'approved' : 'rejected']), $_SERVER['REMOTE_ADDR']]);

    } catch(PDOException $e) {
        $error = 'Error processing review. Please try again.';
    }
}

// Get statistics
try {
    $stmt = $conn->query("SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
        FROM patent_applications");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $conn->query("SELECT COUNT(*) as total_users FROM users WHERE role != 'admin'");
    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];

} catch(PDOException $e) {
    $stats = ['total' => 0, 'submitted' => 0, 'under_review' => 0, 'approved' => 0, 'rejected' => 0];
    $user_count = 0;
}

// Get pending applications
try {
    $stmt = $conn->prepare("SELECT p.*, u.name as inventor_name, u.email, u.organization,
                          COUNT(d.id) as document_count
                          FROM patent_applications p
                          JOIN users u ON p.user_id = u.id
                          LEFT JOIN documents d ON p.id = d.patent_application_id
                          WHERE p.status IN ('submitted', 'under_review')
                          GROUP BY p.id
                          ORDER BY p.date_submitted ASC");
    $stmt->execute();
    $pending_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pending_applications = [];
}

// Get recent activity
try {
    $stmt = $conn->query("SELECT a.*, u.name FROM audit_logs a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 10");
    $recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $recent_activity = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Agri Patent Registry</title>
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
        }

        .admin-header {
            background: linear-gradient(135deg, var(--agri-brown) 0%, var(--soil-brown) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            position: relative;
            overflow: hidden;
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(circle at 20% 80%, rgba(218, 165, 32, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(45, 80, 22, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        .admin-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 0.5rem;
        }

        .admin-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 0;
        }

        .stats-card {
            border-radius: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            border: 3px solid var(--agri-gold);
        }

        .stats-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 30px rgba(0,0,0,0.25);
        }

        .application-card {
            transition: all 0.3s ease;
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }

        .application-card:hover {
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

        .btn-approve {
            background: linear-gradient(135deg, var(--agri-green), var(--agri-light-green));
            border: 2px solid var(--agri-green);
            color: white;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-approve:hover {
            background: linear-gradient(135deg, var(--agri-light-green), var(--agri-green));
            border-color: var(--agri-gold);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.3);
        }

        .btn-reject {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: 2px solid #dc3545;
            color: white;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-reject:hover {
            background: linear-gradient(135deg, #c82333, #dc3545);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .btn-view {
            background: linear-gradient(135deg, var(--agri-blue), #6f42c1);
            border: 2px solid var(--agri-blue);
            color: white;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: linear-gradient(135deg, #6f42c1, var(--agri-blue));
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(70, 130, 180, 0.3);
        }

        .activity-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
        }

        .activity-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 1px solid var(--agri-gold);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            border-color: var(--agri-green);
            box-shadow: 0 2px 8px rgba(45, 80, 22, 0.15);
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

        .modal-content {
            border-radius: 20px;
            border: 3px solid var(--agri-green);
            box-shadow: 0 15px 35px rgba(45, 80, 22, 0.2);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--agri-green), var(--agri-brown));
            color: white;
            border-radius: 17px 17px 0 0;
        }

        .modal-title {
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid var(--agri-green);
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus {
            border-color: var(--agri-gold);
            box-shadow: 0 0 0 0.2rem rgba(218, 165, 32, 0.25);
        }

        .form-label {
            color: var(--agri-brown);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-crown me-3"></i>Admin Dashboard</h1>
                    <p class="mb-0">Manage patent applications and system administration</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="index.php" class="btn btn-light">
                        <i class="fas fa-arrow-left me-2"></i>Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-primary text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-file-alt fa-2x mb-3"></i>
                        <h3><?php echo $stats['total']; ?></h3>
                        <h6>Total Patents</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-warning text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-3"></i>
                        <h3><?php echo $stats['submitted'] + $stats['under_review']; ?></h3>
                        <h6>Pending Review</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-success text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x mb-3"></i>
                        <h3><?php echo $stats['approved']; ?></h3>
                        <h6>Approved</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-info text-white h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x mb-3"></i>
                        <h3><?php echo $user_count; ?></h3>
                        <h6>Users</h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Pending Applications -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Pending Applications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($pending_applications) > 0): ?>
                            <?php foreach ($pending_applications as $application): ?>
                                <div class="card application-card mb-3">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6 class="card-title"><?php echo htmlspecialchars($application['title']); ?></h6>
                                                <p class="card-text text-muted mb-2">
                                                    <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($application['inventor_name']); ?>
                                                    <?php if ($application['organization']): ?>
                                                        <span class="text-muted">• <?php echo htmlspecialchars($application['organization']); ?></span>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="card-text mb-2">
                                                    <?php echo htmlspecialchars(substr($application['description'], 0, 150)) . '...'; ?>
                                                </p>
                                                <div class="d-flex gap-2">
                                                    <span class="badge bg-primary status-badge">
                                                        <i class="fas fa-tag me-1"></i><?php echo ucfirst(str_replace('_', ' ', $application['category'])); ?>
                                                    </span>
                                                    <span class="badge bg-info status-badge">
                                                        <i class="fas fa-paperclip me-1"></i><?php echo $application['document_count']; ?> files
                                                    </span>
                                                    <small class="text-muted">
                                                        Submitted: <?php echo date('M d, Y', strtotime($application['date_submitted'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <div class="btn-group-vertical">
                                                    <button type="button" class="btn btn-sm btn-outline-info mb-2"
                                                            onclick="viewApplication(<?php echo $application['id']; ?>)">
                                                        <i class="fas fa-eye me-1"></i>View Details
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-success me-2"
                                                            onclick="reviewApplication(<?php echo $application['id']; ?>, 'approve')">
                                                        <i class="fas fa-check me-1"></i>Approve
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-danger"
                                                            onclick="reviewApplication(<?php echo $application['id']; ?>, 'reject')">
                                                        <i class="fas fa-times me-1"></i>Reject
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-clipboard-check fa-3x text-success mb-3"></i>
                                <h5 class="text-muted">No Pending Applications</h5>
                                <p class="text-muted">All patent applications have been reviewed.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h6>
                    </div>
                    <div class="card-body">
                        <?php if (count($recent_activity) > 0): ?>
                            <?php foreach ($recent_activity as $activity): ?>
                                <div class="d-flex mb-3">
                                    <div class="flex-shrink-0">
                                        <?php
                                        $icon_class = 'fas fa-circle text-muted';
                                        switch ($activity['action']) {
                                            case 'LOGIN':
                                                $icon_class = 'fas fa-sign-in-alt text-success';
                                                break;
                                            case 'LOGOUT':
                                                $icon_class = 'fas fa-sign-out-alt text-warning';
                                                break;
                                            case 'CREATE':
                                                $icon_class = 'fas fa-plus text-primary';
                                                break;
                                            case 'UPDATE':
                                                $icon_class = 'fas fa-edit text-info';
                                                break;
                                            case 'REVIEW_APPROVE':
                                                $icon_class = 'fas fa-check text-success';
                                                break;
                                            case 'REVIEW_REJECT':
                                                $icon_class = 'fas fa-times text-danger';
                                                break;
                                        }
                                        ?>
                                        <i class="<?php echo $icon_class; ?>"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="small fw-bold"><?php echo htmlspecialchars($activity['name']); ?></div>
                                        <div class="small text-muted">
                                            <?php echo str_replace('_', ' ', $activity['action']); ?> on <?php echo $activity['table_name']; ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo date('M d, H:i', strtotime($activity['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3 mb-0">
                                <i class="fas fa-history fa-2x mb-2"></i><br>
                                No recent activity
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div class="modal fade" id="reviewModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Review Patent Application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" id="review_patent_id" name="patent_id">
                        <input type="hidden" id="review_action" name="action">

                        <div class="mb-3">
                            <label for="review_comments" class="form-label">Comments (Optional)</label>
                            <textarea class="form-control" id="review_comments" name="comments" rows="3"
                                      placeholder="Add comments about your decision..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn" id="review_submit_btn">Submit Review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function reviewApplication(patentId, action) {
            document.getElementById('review_patent_id').value = patentId;
            document.getElementById('review_action').value = action;

            const modal = new bootstrap.Modal(document.getElementById('reviewModal'));
            const submitBtn = document.getElementById('review_submit_btn');

            if (action === 'approve') {
                submitBtn.className = 'btn btn-success';
                submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Approve Patent';
                document.querySelector('.modal-title').innerHTML = '<i class="fas fa-check-circle text-success me-2"></i>Approve Patent Application';
            } else {
                submitBtn.className = 'btn btn-danger';
                submitBtn.innerHTML = '<i class="fas fa-times me-2"></i>Reject Patent';
                document.querySelector('.modal-title').innerHTML = '<i class="fas fa-times-circle text-danger me-2"></i>Reject Patent Application';
            }

            modal.show();
        }

        function viewApplication(patentId) {
            window.location.href = 'patent.php?id=' + patentId;
        }
    </script>
</body>
</html>
