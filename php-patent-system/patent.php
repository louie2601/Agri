<?php
require_once 'index.php';

// Check if patent ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: search.php");
    exit();
}

$patent_id = (int)$_GET['id'];

// Get patent details with inventor information
try {
    $stmt = $conn->prepare("SELECT p.*, u.name as inventor_name, u.email, u.organization, u.contact
                          FROM patent_applications p
                          JOIN users u ON p.user_id = u.id
                          WHERE p.id = ? AND p.status = 'approved'");
    $stmt->execute([$patent_id]);
    $patent = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$patent) {
        $error = 'Patent not found or not yet approved.';
    }
} catch(PDOException $e) {
    $error = 'Error loading patent details.';
}

// Get patent documents
$documents = [];
if (isset($patent)) {
    try {
        $stmt = $conn->prepare("SELECT * FROM documents WHERE patent_application_id = ? ORDER BY uploaded_at DESC");
        $stmt->execute([$patent_id]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $documents = [];
    }
}

// Get related patents (same category, different patent)
$related_patents = [];
if (isset($patent)) {
    try {
        $stmt = $conn->prepare("SELECT p.*, u.name as inventor_name
                              FROM patent_applications p
                              JOIN users u ON p.user_id = u.id
                              WHERE p.category = ? AND p.id != ? AND p.status = 'approved'
                              ORDER BY p.approved_at DESC LIMIT 3");
        $stmt->execute([$patent['category'], $patent_id]);
        $related_patents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $related_patents = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($patent) ? htmlspecialchars($patent['title']) : 'Patent Details'; ?> - Agri Patent Registry</title>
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

        .patent-header {
            background: linear-gradient(135deg, var(--agri-green) 0%, var(--agri-brown) 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            position: relative;
            overflow: hidden;
        }

        .patent-header::before {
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

        .patent-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 0.5rem;
        }

        .patent-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 0;
        }

        .patent-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(45, 80, 22, 0.15);
            border: 3px solid var(--agri-green);
            position: relative;
            overflow: hidden;
        }

        .patent-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--agri-green), var(--agri-gold), var(--agri-green));
        }

        .patent-title {
            color: var(--agri-green);
            font-weight: bold;
            font-size: 2rem;
            margin-bottom: 1rem;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }

        .patent-number {
            font-family: 'Courier New', monospace;
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--agri-gold);
            background: linear-gradient(135deg, var(--agri-brown), var(--soil-brown));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 10px;
            display: inline-block;
            border: 2px solid var(--agri-gold);
        }

        .patent-meta {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(45, 80, 22, 0.1));
            border: 2px solid var(--agri-gold);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .patent-meta h5 {
            color: var(--agri-brown);
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .patent-description {
            line-height: 1.8;
            font-size: 1.1rem;
            color: var(--agri-brown);
        }

        .patent-description h5 {
            color: var(--agri-green);
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .category-badge {
            font-size: 1rem;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            background: linear-gradient(135deg, var(--agri-gold), #b8860b);
            color: var(--agri-brown);
            border: 2px solid var(--agri-brown);
            font-weight: 600;
        }

        .document-card {
            transition: all 0.3s ease;
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            background: rgba(255, 255, 255, 0.9);
        }

        .document-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(45, 80, 22, 0.2);
            border-color: var(--agri-gold);
        }

        .related-patent-card {
            transition: all 0.3s ease;
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            background: rgba(255, 255, 255, 0.9);
        }

        .related-patent-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(45, 80, 22, 0.2);
            border-color: var(--agri-gold);
        }

        .sidebar-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
        }

        .btn-print, .btn-share {
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .btn-print {
            background: linear-gradient(135deg, var(--agri-green), var(--agri-light-green));
            color: white;
        }

        .btn-print:hover {
            background: linear-gradient(135deg, var(--agri-light-green), var(--agri-green));
            border-color: var(--agri-gold);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.3);
        }

        .btn-share {
            background: transparent;
            border: 2px solid var(--agri-brown);
            color: var(--agri-brown);
        }

        .btn-share:hover {
            background: var(--agri-brown);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.3);
        }

        .btn-outline-info {
            border: 2px solid var(--agri-blue);
            color: var(--agri-blue);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .btn-outline-info:hover {
            background: var(--agri-blue);
            color: white;
            transform: translateY(-2px);
        }

        .stats-info {
            background: linear-gradient(135deg, rgba(70, 130, 180, 0.1), rgba(45, 80, 22, 0.1));
            border: 2px solid var(--agri-blue);
            border-radius: 15px;
            padding: 1.5rem;
        }

        .stats-info h6 {
            color: var(--agri-brown);
            font-weight: bold;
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
    </style>
</head>
<body>
    <div class="patent-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1><i class="fas fa-file-contract me-3"></i>Patent Details</h1>
                    <p class="mb-0">Approved agricultural innovation details and documentation</p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <a href="search.php" class="btn btn-light">
                        <i class="fas fa-arrow-left me-2"></i>Back to Search
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            </div>
        <?php elseif (isset($patent)): ?>
            <div class="row">
                <div class="col-lg-8">
                    <!-- Main Patent Details -->
                    <div class="patent-card">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h2 class="mb-2"><?php echo htmlspecialchars($patent['title']); ?></h2>
                                    <span class="category-badge bg-primary text-white">
                                        <i class="fas fa-tag me-1"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($patent['category']))); ?>
                                    </span>
                                </div>
                                <div class="text-end">
                                    <div class="patent-number mb-2">
                                        <?php echo htmlspecialchars($patent['patent_registration_number']); ?>
                                    </div>
                                    <small class="text-muted">
                                        Approved: <?php echo date('F d, Y', strtotime($patent['approved_at'])); ?>
                                    </small>
                                </div>
                            </div>

                            <div class="patent-meta">
                                <h5><i class="fas fa-user me-2"></i>Inventor Information</h5>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <strong>Name:</strong> <?php echo htmlspecialchars($patent['inventor_name']); ?>
                                    </div>
                                    <?php if ($patent['organization']): ?>
                                        <div class="col-md-6">
                                            <strong>Organization:</strong> <?php echo htmlspecialchars($patent['organization']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($patent['contact']): ?>
                                        <div class="col-md-6">
                                            <strong>Contact:</strong> <?php echo htmlspecialchars($patent['contact']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-md-6">
                                        <strong>Submitted:</strong> <?php echo date('F d, Y', strtotime($patent['date_submitted'])); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="patent-description">
                                <h5><i class="fas fa-align-left me-2"></i>Description</h5>
                                <div class="mt-3">
                                    <?php echo nl2br(htmlspecialchars($patent['description'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Documents Section -->
                    <?php if (count($documents) > 0): ?>
                        <div class="card mt-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-paperclip me-2"></i>Supporting Documents</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($documents as $document): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="card document-card">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-shrink-0">
                                                            <i class="fas fa-file-<?php echo getFileIcon($document['file_type']); ?> fa-2x text-primary"></i>
                                                        </div>
                                                        <div class="flex-grow-1 ms-3">
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($document['original_name']); ?></h6>
                                                            <small class="text-muted">
                                                                <?php echo formatFileSize($document['file_size']); ?> •
                                                                <?php echo strtoupper($document['file_type']); ?>
                                                            </small>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <a href="<?php echo htmlspecialchars($document['file_path']); ?>"
                                                               target="_blank" class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-download me-1"></i>Download
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Patent Actions -->
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button onclick="window.print()" class="btn btn-outline-primary">
                                    <i class="fas fa-print me-2"></i>Print Patent
                                </button>
                                <button onclick="sharePatent()" class="btn btn-outline-secondary">
                                    <i class="fas fa-share me-2"></i>Share Patent
                                </button>
                                <a href="search.php?category=<?php echo urlencode($patent['category']); ?>" class="btn btn-outline-info">
                                    <i class="fas fa-list me-2"></i>More in <?php echo ucfirst(str_replace('_', ' ', $patent['category'])); ?>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Related Patents -->
                    <?php if (count($related_patents) > 0): ?>
                        <div class="card mt-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-link me-2"></i>Related Patents</h6>
                            </div>
                            <div class="card-body">
                                <?php foreach ($related_patents as $related): ?>
                                    <div class="card related-patent-card mb-3">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <a href="patent.php?id=<?php echo $related['id']; ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($related['title']); ?>
                                                </a>
                                            </h6>
                                            <p class="card-text small text-muted mb-2">
                                                by <?php echo htmlspecialchars($related['inventor_name']); ?>
                                            </p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-success">
                                                    <?php echo htmlspecialchars($related['patent_registration_number']); ?>
                                                </span>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y', strtotime($related['approved_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <a href="search.php?category=<?php echo urlencode($patent['category']); ?>" class="btn btn-sm btn-outline-primary w-100">
                                    View All <?php echo ucfirst(str_replace('_', ' ', $patent['category'])); ?> Patents
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Patent Statistics -->
                    <div class="card mt-4">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Patent Statistics</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            try {
                                $stmt = $conn->prepare("SELECT COUNT(*) as total FROM patent_applications WHERE status = 'approved' AND category = ?");
                                $stmt->execute([$patent['category']]);
                                $category_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

                                $stmt = $conn->prepare("SELECT COUNT(*) as total FROM patent_applications WHERE status = 'approved' AND user_id = ?");
                                $stmt->execute([$patent['user_id']]);
                                $inventor_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                            } catch(PDOException $e) {
                                $category_count = 0;
                                $inventor_count = 0;
                            }
                            ?>
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-end">
                                        <div class="h4 text-primary mb-0"><?php echo $category_count; ?></div>
                                        <small class="text-muted">In Category</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="h4 text-success mb-0"><?php echo $inventor_count; ?></div>
                                    <small class="text-muted">By Inventor</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function sharePatent() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo isset($patent) ? htmlspecialchars($patent['title']) : 'Patent'; ?>',
                    text: 'Check out this agricultural patent: <?php echo isset($patent) ? htmlspecialchars($patent['title']) : ''; ?>',
                    url: window.location.href
                });
            } else {
                // Fallback for browsers that don't support Web Share API
                const url = window.location.href;
                navigator.clipboard.writeText(url).then(function() {
                    alert('Patent link copied to clipboard!');
                });
            }
        }

        <?php
        function getFileIcon($file_type) {
            $icons = [
                'pdf' => 'pdf',
                'doc' => 'word',
                'docx' => 'word',
                'jpg' => 'image',
                'jpeg' => 'image',
                'png' => 'image'
            ];
            return isset($icons[$file_type]) ? $icons[$file_type] : 'alt';
        }

        function formatFileSize($bytes) {
            if ($bytes >= 1048576) {
                return round($bytes / 1048576, 2) . ' MB';
            } elseif ($bytes >= 1024) {
                return round($bytes / 1024, 2) . ' KB';
            } else {
                return $bytes . ' bytes';
            }
        }
        ?>
    </script>
</body>
</html>
