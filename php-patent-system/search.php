<?php
require_once 'database.php';

// Initialize search variables
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$inventor = isset($_GET['inventor']) ? $_GET['inventor'] : '';

// Build query for approved patents only
$where_conditions = ["p.status = 'approved'"];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($category)) {
    $where_conditions[] = "p.category = ?";
    $params[] = $category;
    $types .= "s";
}

if (!empty($inventor)) {
    $where_conditions[] = "u.name LIKE ?";
    $params[] = "%$inventor%";
    $types .= "s";
}

$where_clause = implode(' AND ', $where_conditions);

// Get search results
$patents = [];
$sql = "SELECT p.*, u.name as inventor_name, u.organization,
                          COUNT(d.id) as document_count
                          FROM patent_applications p
                          JOIN users u ON p.user_id = u.id
                          LEFT JOIN documents d ON p.id = d.patent_application_id
                          WHERE $where_clause
                          GROUP BY p.id
                          ORDER BY p.approved_at DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $patents = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Get categories for filter dropdown
$categories = [];
$result = $conn->query("SELECT DISTINCT category FROM patent_applications WHERE status = 'approved' ORDER BY category");
if ($result) {
    $categories = $result->fetch_all(MYSQLI_ASSOC);
}

// Get statistics
$total_patents = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM patent_applications WHERE status = 'approved'");
if ($result) {
    $total_patents = $result->fetch_assoc()['total'];
}

$total_inventors = 0;
$result = $conn->query("SELECT COUNT(DISTINCT user_id) as total_inventors FROM patent_applications WHERE status = 'approved'");
if ($result) {
    $total_inventors = $result->fetch_assoc()['total_inventors'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Patents - Agri Patent Registry</title>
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

        .search-header {
            background: linear-gradient(135deg, var(--agri-green) 0%, var(--agri-brown) 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            position: relative;
            overflow: hidden;
        }

        .search-header::before {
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

        .search-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 0.5rem;
        }

        .search-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 0;
        }

        .stats-counter {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--agri-gold);
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .patent-card {
            transition: all 0.3s ease;
            border: 2px solid var(--agri-green);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.1);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .patent-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--agri-green), var(--agri-gold), var(--agri-green));
        }

        .patent-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 30px rgba(45, 80, 22, 0.2);
            border-color: var(--agri-gold);
        }

        .category-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, var(--agri-gold), #b8860b);
            color: var(--agri-brown);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            border: 2px solid var(--agri-brown);
        }

        .patent-title {
            color: var(--agri-green);
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .patent-title:hover {
            color: var(--agri-brown);
        }

        .inventor-info {
            color: var(--agri-brown);
            font-weight: 500;
        }

        .patent-number {
            background: linear-gradient(135deg, var(--agri-green), var(--agri-light-green));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .filter-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(45, 80, 22, 0.15);
            border: 2px solid var(--agri-green);
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid var(--agri-green);
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--agri-gold);
            box-shadow: 0 0 0 0.2rem rgba(218, 165, 32, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--agri-green), var(--agri-light-green));
            border: 2px solid var(--agri-green);
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--agri-light-green), var(--agri-green));
            border-color: var(--agri-gold);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(45, 80, 22, 0.3);
        }

        .btn-outline-primary {
            border: 2px solid var(--agri-green);
            color: var(--agri-green);
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .btn-outline-primary:hover {
            background: var(--agri-green);
            border-color: var(--agri-green);
            color: white;
            transform: translateY(-2px);
        }

        .stats-section {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(45, 80, 22, 0.1));
            border: 2px solid var(--agri-gold);
            border-radius: 15px;
            padding: 2rem;
        }

        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--agri-brown);
        }

        .no-results i {
            color: var(--agri-gold);
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="search-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1><i class="fas fa-search me-3"></i>Patent Search</h1>
                    <p class="mb-0">Discover approved agricultural innovations and patents</p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <div class="stats-counter"><?php echo $total_patents; ?></div>
                    <small class="text-white-50">Approved Patents</small>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Search Form -->
        <div class="card filter-card mb-4">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">
                                <i class="fas fa-search me-2"></i>Search Keywords
                            </label>
                            <input type="text" class="form-control" id="search" name="search"
                                   placeholder="Search by title, description..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="category" class="form-label">
                                <i class="fas fa-tag me-2"></i>Category
                            </label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                                            <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($cat['category']))); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="inventor" class="form-label">
                                <i class="fas fa-user me-2"></i>Inventor
                            </label>
                            <input type="text" class="form-control" id="inventor" name="inventor"
                                   placeholder="Search by inventor name..."
                                   value="<?php echo htmlspecialchars($inventor); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Search
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <i class="fas fa-file-contract fa-2x text-primary mb-3"></i>
                        <h3 class="text-primary"><?php echo $total_patents; ?></h3>
                        <h6>Approved Patents</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x text-success mb-3"></i>
                        <h3 class="text-success"><?php echo $total_inventors; ?></h3>
                        <h6>Active Inventors</h6>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Results -->
        <div class="row">
            <?php if (count($patents) > 0): ?>
                <?php foreach ($patents as $patent): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card patent-card position-relative">
                            <div class="category-badge">
                                <span class="badge bg-primary">
                                    <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($patent['category']))); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title mb-3">
                                    <a href="patent.php?id=<?php echo $patent['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($patent['title']); ?>
                                    </a>
                                </h5>

                                <div class="patent-meta mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-user text-muted me-2"></i>
                                        <span class="text-muted"><?php echo htmlspecialchars($patent['inventor_name']); ?></span>
                                        <?php if ($patent['organization']): ?>
                                            <small class="text-muted ms-2">• <?php echo htmlspecialchars($patent['organization']); ?></small>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-certificate text-success me-2"></i>
                                        <span class="fw-bold text-success"><?php echo htmlspecialchars($patent['patent_registration_number']); ?></span>
                                    </div>

                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-calendar-check text-info me-2"></i>
                                        <small class="text-muted">Approved: <?php echo date('M d, Y', strtotime($patent['approved_at'])); ?></small>
                                    </div>
                                </div>

                                <p class="card-text">
                                    <?php echo htmlspecialchars(substr($patent['description'], 0, 150)) . '...'; ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <div>
                                        <?php if ($patent['document_count'] > 0): ?>
                                            <span class="badge bg-info">
                                                <i class="fas fa-paperclip me-1"></i><?php echo $patent['document_count']; ?> files
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="patent.php?id=<?php echo $patent['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i>View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-4"></i>
                            <h4 class="text-muted">No Patents Found</h4>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($category) || !empty($inventor)): ?>
                                    Try adjusting your search criteria or browse all patents.
                                <?php else: ?>
                                    No approved patents are available yet. Check back later for new innovations!
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($search) || !empty($category) || !empty($inventor)): ?>
                                <a href="search.php" class="btn btn-primary">
                                    <i class="fas fa-list me-2"></i>View All Patents
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination (if needed) -->
        <?php if (count($patents) >= 12): ?>
            <nav aria-label="Patent search pagination" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item disabled">
                        <span class="page-link">Previous</span>
                    </li>
                    <li class="page-item active">
                        <span class="page-link">1</span>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">Next</span>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
