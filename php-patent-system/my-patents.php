<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's patents with document counts
$stmt = $conn->prepare("SELECT p.*, COUNT(d.id) as document_count
                      FROM patent_applications p
                      LEFT JOIN documents d ON p.id = d.patent_application_id
                      WHERE p.user_id = ?
                      GROUP BY p.id
                      ORDER BY p.date_submitted DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patents = [];
while ($row = $result->fetch_assoc()) {
    $patents[] = $row;
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patents - Agri Patent Registry</title>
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

        .patents-header {
            background: linear-gradient(135deg, var(--agri-green) 0%, var(--agri-brown) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .patent-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .patent-card:hover {
            border-color: var(--agri-gold);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(45, 80, 22, 0.15);
        }

        .status-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .patent-title {
            color: var(--agri-green);
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .patent-meta {
            color: var(--agri-brown);
            font-size: 0.9rem;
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

        .btn-action {
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            margin-right: 0.5rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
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

        .stats-summary {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(45, 80, 22, 0.1));
            border: 2px solid var(--agri-gold);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>
    <div class="patents-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-file-contract me-3"></i>My Patents</h1>
                    <p class="mb-0">Manage and track all your patent applications</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-lg-0">
                    <a href="javascript:history.back()" class="btn back-btn me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back
                    </a>
                    <?php if ($_SESSION['role'] == 'inventor'): ?>
                    <a href="submit_patent.php" class="btn btn-warning">
                        <i class="fas fa-plus me-2"></i>New Patent
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Summary -->
        <div class="stats-summary">
            <div class="row text-center">
                <div class="col-md-3">
                    <div class="h4 text-primary mb-1"><?php echo count($patents); ?></div>
                    <small class="text-muted">Total Patents</small>
                </div>
                <div class="col-md-3">
                    <div class="h4 text-success mb-1">
                        <?php echo count(array_filter($patents, fn($p) => $p['status'] === 'approved')); ?>
                    </div>
                    <small class="text-muted">Approved</small>
                </div>
                <div class="col-md-3">
                    <div class="h4 text-warning mb-1">
                        <?php echo count(array_filter($patents, fn($p) => in_array($p['status'], ['pending','submitted','under_review']))); ?>
                    </div>
                    <small class="text-muted">In Review</small>
                </div>
                <div class="col-md-3">
                    <div class="h4 text-danger mb-1">
                        <?php echo count(array_filter($patents, fn($p) => $p['status'] === 'rejected')); ?>
                    </div>
                    <small class="text-muted">Rejected</small>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <?php if (count($patents) > 0): ?>
                    <?php foreach ($patents as $patent): ?>
                        <div class="patent-card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h5 class="patent-title">
                                            <?php echo htmlspecialchars($patent['title']); ?>
                                        </h5>
                                        <div class="patent-meta mb-3">
                                            <div class="d-flex gap-3 flex-wrap">
                                                <span>
                                                    <i class="fas fa-tag me-1"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $patent['category'])); ?>
                                                </span>
                                                <span>
                                                    <i class="fas fa-calendar me-1"></i>
                                                    Submitted: <?php echo date('M d, Y', strtotime($patent['date_submitted'])); ?>
                                                </span>
                                                <?php if ($patent['document_count'] > 0): ?>
                                                    <span>
                                                        <i class="fas fa-paperclip me-1"></i>
                                                        <?php echo $patent['document_count']; ?> files
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <p class="text-muted">
                                            <?php echo htmlspecialchars(substr($patent['description'], 0, 200)) . '...'; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <div class="mb-3">
                                            <?php
                                            $status_info = [
                                                'pending' => ['class' => 'bg-warning text-dark', 'icon' => 'fas fa-clock'],
                                                'submitted' => ['class' => 'bg-warning text-dark', 'icon' => 'fas fa-clock'],
                                                'under_review' => ['class' => 'bg-warning text-dark', 'icon' => 'fas fa-clock'],
                                                'approved' => ['class' => 'bg-success', 'icon' => 'fas fa-check-circle'],
                                                'rejected' => ['class' => 'bg-danger', 'icon' => 'fas fa-times-circle']
                                            ];
                                            $current_status = $status_info[$patent['status']] ?? ['class' => 'bg-secondary', 'icon' => 'fas fa-question-circle'];
                                            ?>
                                            <span class="badge <?php echo $current_status['class']; ?> status-badge">
                                                <i class="<?php echo $current_status['icon']; ?> me-1"></i>
                                                <?php echo ucfirst(str_replace('_', ' ', $patent['status'])); ?>
                                            </span>
                                        </div>

                                        <?php if ($patent['patent_registration_number']): ?>
                                            <div class="patent-number mb-3">
                                                <small class="text-white">
                                                    <?php echo htmlspecialchars($patent['patent_registration_number']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>

                                        <div class="btn-group-vertical w-100">
                                            <a href="view_patent.php?id=<?php echo $patent['id']; ?>" class="btn btn-outline-primary btn-action">
                                                <i class="fas fa-eye me-1"></i>View Details
                                            </a>
                                            <?php if ($patent['status'] === 'rejected'): ?>
                                                <a href="submit_patent.php?edit=<?php echo $patent['id']; ?>" class="btn btn-outline-warning btn-action">
                                                    <i class="fas fa-edit me-1"></i>Resubmit
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-seedling fa-4x mb-4"></i>
                        <h3>No Patents Yet</h3>
                        <p class="lead">Start your agricultural innovation journey by submitting your first patent application.</p>
                        <?php if ($_SESSION['role'] == 'inventor'): ?>
                            <a href="submit_patent.php" class="btn btn-success btn-lg">
                                <i class="fas fa-plus-circle me-2"></i>Submit Your First Patent
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>