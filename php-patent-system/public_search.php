<?php
session_start();
require_once 'database.php';

// Load centralized categories
$categories = include __DIR__ . '/data/categories.php';
// Merge subcategories for client-side population
$all_subcategories = $categories['patent_categories'] + $categories['utility_model_categories'];
$all_subcategories['Other'] = $categories['other_ip'];

$search_query = $_GET['query'] ?? '';
$search_category = $_GET['category'] ?? '';
$search_subcategory = $_GET['subcategory'] ?? '';
$search_inventor = $_GET['inventor'] ?? '';
$search_date = $_GET['date'] ?? '';
$patents = [];
$message = '';

// Pagination
$limit = min(100, max(1, intval($_GET['limit'] ?? 20)));
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$sql = "SELECT p.id, p.title, p.description, p.category, p.approved_at, u.name as inventor_name 
    FROM patent_applications p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'approved'";
$params = [];
$types = '';

if (!empty($search_query)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = '%' . $search_query . '%';
    $params[] = '%' . $search_query . '%';
    $types .= 'ss';
}
// If subcategory provided (for utility models), use that; otherwise use selected category
if (!empty($search_subcategory)) {
    $sql .= " AND p.subcategory = ?";
    $params[] = $search_subcategory;
    $types .= 's';
} else if (!empty($search_category)) {
    $sql .= " AND p.category = ?";
    $params[] = $search_category;
    $types .= 's';
}
if (!empty($search_inventor)) {
    $sql .= " AND u.name LIKE ?";
    $params[] = '%' . $search_inventor . '%';
    $types .= 's';
}
if (!empty($search_date)) {
    $sql .= " AND DATE(p.approved_at) = ?";
    $params[] = $search_date;
    $types .= 's';
}

$sql .= " ORDER BY p.approved_at DESC LIMIT ? OFFSET ?";

// append pagination params
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $patents[] = $row;
    }
    $stmt->close();
} else {
    $message = "Error preparing statement: " . $conn->error;
}

$page_title = "Public Patent Search";
include 'header.php';
?>

<style>
body {
    background-image: url('images/Innovative-agriculture-1-sito-EN.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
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
<div class="overlay"></div>

<div class="container mt-4">
    <h2 class="text-success mb-4">Public Patent Search</h2>
    <?php if ($message): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="card p-4 shadow-sm mb-4">
        <form action="public_search.php" method="GET">
            <div class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="query" class="form-control" placeholder="Search by title or description" value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <option value="Crop Variety" <?php echo ($search_category == 'Crop Variety') ? 'selected' : ''; ?>>Crop Variety</option>
                        <option value="Machinery" <?php echo ($search_category == 'Machinery') ? 'selected' : ''; ?>>Machinery</option>
                        <option value="Fertilizer" <?php echo ($search_category == 'Fertilizer') ? 'selected' : ''; ?>>Fertilizer</option>
                        <option value="Technology" <?php echo ($search_category == 'Technology') ? 'selected' : ''; ?>>Technology</option>
                        <option value="Utility Model" <?php echo ($search_category == 'Utility Model') ? 'selected' : ''; ?>>Utility Model</option>
                        <option value="Other" <?php echo ($search_category == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div id="subcategory-container" style="display:none;">
                        <select id="subcategory" name="subcategory" class="form-select">
                            <option value="">All Subcategories</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <input type="text" name="inventor" class="form-control" placeholder="Search by inventor name" value="<?php echo htmlspecialchars($search_inventor); ?>">
                </div>
                <div class="col-md-3">
                    <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($search_date); ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-success w-100">Search</button>
                </div>
            </div>
        </form>
    </div>

    <?php if (empty($patents)): ?>
        <div class="alert alert-info" role="alert">
            No approved patents found matching your criteria.
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($patents as $patent): ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body text-start">
                            <h5 class="card-title text-primary"><?php echo htmlspecialchars($patent['title']); ?></h5>
                            <p class="card-text"><strong>Inventor:</strong> <?php echo htmlspecialchars($patent['inventor_name']); ?></p>
                            <p class="card-text"><strong>Category:</strong> <?php echo htmlspecialchars($patent['category']); ?></p>
                            <p class="card-text"><strong>Approval Date:</strong> <?php echo htmlspecialchars($patent['approved_at']); ?></p>
                            <p class="card-text"><strong>Abstract:</strong><br><?php echo nl2br(htmlspecialchars(substr($patent['description'], 0, 200))) . (strlen($patent['description']) > 200 ? '...' : ''); ?></p>
                            <a href="view_patent.php?id=<?php echo $patent['id']; ?>" class="btn btn-sm btn-outline-primary mt-2">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <!-- Pagination controls -->
        <nav aria-label="Search results pagination" class="mt-3">
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item"><a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a></li>
                <?php endif; ?>
                <li class="page-item"><a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a></li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>

<script>
const allSubcategories = <?php echo json_encode($all_subcategories, JSON_UNESCAPED_UNICODE); ?>;
const searchCategorySelect = document.querySelector('select[name="category"]');
const searchSubContainer = document.getElementById('subcategory-container');
const searchSubSelect = document.getElementById('subcategory');

function populateSearchSubcategories() {
    searchSubSelect.innerHTML = '<option value="">All Subcategories</option>';
    for (const group in allSubcategories) {
        const optgroup = document.createElement('optgroup');
        optgroup.label = group;
        allSubcategories[group].forEach(item => {
            const opt = document.createElement('option');
            opt.value = item;
            opt.textContent = item;
            optgroup.appendChild(opt);
        });
        searchSubSelect.appendChild(optgroup);
    }
}

if (searchCategorySelect) {
    searchCategorySelect.addEventListener('change', function() {
        if (this.value && this.value !== '') {
            populateSearchSubcategories();
            searchSubContainer.style.display = 'block';
        } else {
            searchSubContainer.style.display = 'none';
            searchSubSelect.value = '';
        }
    });

    // Show on load if category is set
    if (searchCategorySelect.value && searchCategorySelect.value !== '') {
        populateSearchSubcategories();
        searchSubContainer.style.display = 'block';
        const pre = <?php echo json_encode($search_subcategory); ?>;
        if (pre) searchSubSelect.value = pre;
    }
}
</script>