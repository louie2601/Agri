<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$user_id = $_SESSION['user_id'];

// Get current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = isset($_POST['name']) ? trim(htmlspecialchars($_POST['name'])) : '';
    $contact = isset($_POST['contact']) ? trim(htmlspecialchars($_POST['contact'])) : '';
    $organization = isset($_POST['organization']) ? trim(htmlspecialchars($_POST['organization'])) : '';

    if (empty($name)) {
        $error = 'Name is required.';
    } elseif (!empty($contact) && !is_numeric($contact)) {
        $error = 'Contact number must be a numeric value.';
    } else {
        $stmt = $conn->prepare("UPDATE users SET name = ?, contact = ?, organization = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->bind_param("sssi", $name, $contact, $organization, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['name'] = $name;
            $success = 'Profile updated successfully!';

            // Refresh user data
            $stmt->close();
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        } else {
            $error = 'Error updating profile. Please try again.';
        }
        $stmt->close();
    }
}

// Get user statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total_patents, SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_patents, SUM(CASE WHEN status IN ('submitted','under_review','pending') THEN 1 ELSE 0 END) as pending_patents FROM patent_applications WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patent_stats = $result->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$unread_notifications = $result->fetch_assoc()['unread'];
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Agri Patent Registry</title>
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

        .profile-header {
            background: linear-gradient(135deg, var(--agri-blue) 0%, var(--agri-green) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(circle at 20% 80%, rgba(218, 165, 32, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(74, 124, 89, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        .profile-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 0.5rem;
        }

        .profile-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 0;
        }

        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(45, 80, 22, 0.15);
            border: 3px solid var(--agri-green);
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

        .form-control {
            border-radius: 12px;
            border: 2px solid var(--agri-green);
            background: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--agri-gold);
            box-shadow: 0 0 0 0.2rem rgba(218, 165, 32, 0.25);
            background: white;
        }

        .form-control[readonly] {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            color: var(--agri-brown);
            font-weight: 600;
        }

        .form-label {
            color: var(--agri-brown);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-label i {
            color: var(--agri-green);
            width: 20px;
        }

        .form-text {
            color: var(--agri-brown);
            font-style: italic;
            opacity: 0.8;
        }

        .btn-update {
            background: linear-gradient(135deg, var(--agri-gold) 0%, #b8860b 100%);
            border: 2px solid var(--agri-gold);
            color: var(--agri-brown);
            border-radius: 15px;
            padding: 1rem 2.5rem;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            background: linear-gradient(135deg, #b8860b 0%, var(--agri-gold) 100%);
            border-color: var(--agri-brown);
            color: var(--agri-brown);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(218, 165, 32, 0.4);
        }

        .sidebar-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
        }

        .quick-action-btn {
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            margin-bottom: 0.5rem;
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .account-info-card {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(45, 80, 22, 0.1));
            border: 2px solid var(--agri-gold);
            border-radius: 15px;
        }

        .stats-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--agri-green);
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

        .alert {
            border-radius: 12px;
            border: none;
        }

        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }

        .badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border-radius: 15px;
        }
    </style>
</head>
<body>
    <div class="profile-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-user-circle me-3"></i>My Profile</h1>
                    <p class="mb-0">Manage your account information and preferences</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-lg-0">
                    <a href="javascript:history.back()" class="btn btn-light">
                        <i class="fas fa-arrow-left me-2"></i>Back
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="profile-card">
                    <div class="card-body p-4">
                        <h3 class="mb-4"><i class="fas fa-edit me-2"></i>Update Profile Information</h3>

                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">
                                            <i class="fas fa-user me-2"></i>Full Name *
                                        </label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-2"></i>Email Address
                                        </label>
                                        <input type="email" class="form-control" id="email"
                                               value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                        <div class="form-text">Email cannot be changed</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="contact" class="form-label">
                                            <i class="fas fa-phone me-2"></i>Contact Number
                                        </label>
                                        <input type="text" class="form-control" id="contact" name="contact"
                                               value="<?php echo htmlspecialchars($user['contact'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="organization" class="form-label">
                                            <i class="fas fa-building me-2"></i>Organization
                                        </label>
                                        <input type="text" class="form-control" id="organization" name="organization"
                                               value="<?php echo htmlspecialchars($user['organization'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-user-tag me-2"></i>Account Type
                                </label>
                                <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" readonly>
                                <div class="form-text">Account type cannot be changed</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-update text-white">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Account Statistics -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Account Statistics</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <div class="h4 text-primary mb-0"><?php echo $patent_stats['total_patents']; ?></div>
                                <small class="text-muted">Total Patents</small>
                            </div>
                            <div class="col-4">
                                <div class="h4 text-success mb-0"><?php echo $patent_stats['approved_patents']; ?></div>
                                <small class="text-muted">Approved</small>
                            </div>
                            <div class="col-4">
                                <div class="h4 text-warning mb-0"><?php echo $patent_stats['pending_patents']; ?></div>
                                <small class="text-muted">Pending</small>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center">
                            <span>Unread Notifications</span>
                            <span class="badge bg-info"><?php echo $unread_notifications; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Account Actions -->
                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <?php if ($_SESSION['role'] == 'inventor'): ?>
                                <a href="submit_patent.php" class="btn btn-success">
                                    <i class="fas fa-plus-circle me-2"></i>New Patent
                                </a>
                            <?php endif; ?>
                            <a href="notifications.php" class="btn btn-info">
                                <i class="fas fa-bell me-2"></i>Notifications
                                <?php if ($unread_notifications > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo $unread_notifications; ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="my-patents.php" class="btn btn-primary">
                                <i class="fas fa-list me-2"></i>My Patents
                            </a>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <a href="admin_dashboard.php" class="btn btn-warning">
                                    <i class="fas fa-cog me-2"></i>Admin Panel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Account Info -->
                <div class="card mt-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Account Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Member Since:</strong><br>
                            <span class="text-muted"><?php echo ($user['created_at'] !== null) ? date('F d, Y', strtotime($user['created_at'])) : 'N/A'; ?></span>
                        </div>
                        <div class="mb-3">
                            <strong>Last Updated:</strong><br>
                            <span class="text-muted"><?php echo ($user['updated_at'] !== null) ? date('F d, Y', strtotime($user['updated_at'])) : 'N/A'; ?></span>
                        </div>
                        <div class="mb-0">
                            <strong>Account Status:</strong><br>
                            <span class="badge bg-success">Active</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>