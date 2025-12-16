<?php
session_start(); // Start session at the very beginning
require_once 'database.php';
// Load centralized categories
$categories = include __DIR__ . '/data/categories.php';
// Merge subcategories for client-side population
$all_subcategories = $categories['patent_categories'] + $categories['utility_model_categories'];
$all_subcategories['Other'] = $categories['other_ip'];
// require_once 'functions.php'; // If there were other global functions, they would go here

// Simple check for logged-in status
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to generate a unique patent registration number
function generatePatentNumber() {
    return 'AGP-' . date('Y') . '-' . substr(uniqid(), -4);
}

// Check if user is logged in and is an inventor
if (!isLoggedIn() || $_SESSION['role'] !== 'inventor') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Check if editing existing patent
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_data = null;

if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM patent_applications WHERE id = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $edit_id, $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $edit_data = $result->fetch_assoc();
        $stmt->close();

        if (!$edit_data) {
            $error = 'Patent application not found or access denied.';
            $edit_id = 0;
        }
    } else {
        $error = 'Error preparing to load patent application.';
        $edit_id = 0;
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $description = $_POST['description'];
    // Top-level category and optional subcategory
    $category = $_POST['category'] ?? '';
    $subcategory = !empty($_POST['subcategory']) ? $_POST['subcategory'] : null;

    if (empty($title) || empty($description) || empty($category)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Start transaction
        $conn->begin_transaction();
        try {
            if ($edit_id > 0) {
                // Update existing patent (including subcategory)
                $stmt = $conn->prepare("UPDATE patent_applications SET title = ?, description = ?, category = ?, subcategory = ?, status = 'submitted', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
                if ($stmt) {
                    $stmt->bind_param("ssssii", $title, $description, $category, $subcategory, $edit_id, $_SESSION['user_id']);
                    $stmt->execute();
                    $stmt->close();
                    $patent_id = $edit_id;
                    $success = 'Patent application updated successfully!';

                    // Log the update
                    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address) VALUES (?, 'UPDATE', 'patent_applications', ?, ?, ?)");
                    if ($stmt) {
                        $new_values_json = json_encode(['title' => $title, 'category' => $category]);
                        $stmt->bind_param("iiss", $_SESSION['user_id'], $patent_id, $new_values_json, $_SERVER['REMOTE_ADDR']);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            } else {
                // Create new patent
                $patent_number = generatePatentNumber();
                $stmt = $conn->prepare("INSERT INTO patent_applications (user_id, title, description, category, subcategory, patent_registration_number, status) VALUES (?, ?, ?, ?, ?, ?, 'submitted')");
                if ($stmt) {
                    $stmt->bind_param("isssss", $_SESSION['user_id'], $title, $description, $category, $subcategory, $patent_number);
                    $stmt->execute();
                    $patent_id = $conn->insert_id;
                    $stmt->close();
                    $success = 'Patent application submitted successfully! Your patent registration number is: ' . $patent_number;

                    // Log the creation
                    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address) VALUES (?, 'CREATE', 'patent_applications', ?, ?, ?)");
                    if ($stmt) {
                        $new_values_json = json_encode(['title' => $title, 'category' => $category, 'patent_number' => $patent_number]);
                        $stmt->bind_param("iiss", $_SESSION['user_id'], $patent_id, $new_values_json, $_SERVER['REMOTE_ADDR']);
                        $stmt->execute();
                        $stmt->close();
                    }

                    // Create notification for admin
                    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) SELECT id, 'New Patent Application', ?, 'info' FROM users WHERE role = 'admin'");
                    if ($stmt) {
                        $message_text = 'A new patent application "' . $title . '" has been submitted and requires review.';
                        $stmt->bind_param("s", $message_text);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }

            // Handle file uploads
            if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
                $upload_dir = 'uploads/patents/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
                $max_file_size = 5 * 1024 * 1024; // 5MB

                foreach ($_FILES['documents']['name'] as $key => $filename) {
                    if (!empty($filename)) {
                        $file_tmp = $_FILES['documents']['tmp_name'][$key];
                        $file_size = $_FILES['documents']['size'][$key];
                        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                        if (!in_array($file_ext, $allowed_types)) {
                            $error = 'Invalid file type: ' . $filename . '. Allowed types: ' . implode(', ', $allowed_types);
                            continue;
                        }

                        if ($file_size > $max_file_size) {
                            $error = 'File too large: ' . $filename . '. Maximum size: 5MB';
                            continue;
                        }

                        $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
                        $file_path = $upload_dir . $new_filename;

                        if (move_uploaded_file($file_tmp, $file_path)) {
                            // Save file info to database
                            $stmt = $conn->prepare("INSERT INTO documents (patent_application_id, filename, original_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                            if ($stmt) {
                                $stmt->bind_param("issssi", $patent_id, $new_filename, $filename, $file_path, $file_ext, $file_size);
                                $stmt->execute();
                                $stmt->close();

                                // Log file upload
                                $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address) VALUES (?, 'UPLOAD', 'documents', ?, ?, ?)");
                                if ($stmt) {
                                    $new_values_json = json_encode(['filename' => $filename, 'patent_id' => $patent_id]);
                                    $stmt->bind_param("iiss", $_SESSION['user_id'], $conn->insert_id, $new_values_json, $_SERVER['REMOTE_ADDR']);
                                    $stmt->execute();
                                    $stmt->close();
                                }
                            }
                        }
                    }
                }
            }

            $conn->commit();
            if (empty($error)) {
                header("Location: view_patent.php?id=" . $patent_id);
                exit();
            }

        } catch(Exception $e) {
            $conn->rollback();
            $error = 'Error saving patent application. Please try again. ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_id > 0 ? 'Edit' : 'New'; ?> Patent Application - Agri Patent Registry</title>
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

        .form-container {
            max-width: 900px;
            margin: 0 auto;
        }

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(45, 80, 22, 0.15);
            border: 3px solid var(--agri-green);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, var(--agri-green) 0%, var(--agri-brown) 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
        }

        .form-header::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 25px solid transparent;
            border-right: 25px solid transparent;
            border-top: 25px solid var(--agri-green);
        }

        .form-header i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--agri-gold);
            filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.3));
        }

        .form-header h2 {
            font-size: 2rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 0.5rem;
        }

        .form-header p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin: 0;
        }

        .card-body {
            padding: 2.5rem;
        }

        .form-control, .form-select {
            border-radius: 12px;
            border: 2px solid #e0e0e0;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--agri-green);
            box-shadow: 0 0 0 0.2rem rgba(45, 80, 22, 0.25);
            background: white;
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

        .btn-submit {
            background: linear-gradient(135deg, var(--agri-gold) 0%, #b8860b 100%);
            border: 2px solid var(--agri-gold);
            color: var(--agri-brown);
            border-radius: 15px;
            padding: 1rem 2.5rem;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #b8860b 0%, var(--agri-gold) 100%);
            border-color: var(--agri-brown);
            color: var(--agri-brown);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(218, 165, 32, 0.4);
        }

        .btn-cancel {
            background: transparent;
            border: 2px solid var(--agri-brown);
            color: var(--agri-brown);
            border-radius: 15px;
            padding: 1rem 2.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: var(--agri-brown);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(139, 69, 19, 0.3);
        }

        .file-upload-area {
            border: 3px dashed var(--agri-gold);
            border-radius: 15px;
            padding: 2.5rem;
            text-align: center;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, rgba(218, 165, 32, 0.05) 0%, rgba(45, 80, 22, 0.05) 100%);
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: var(--agri-green);
            background: linear-gradient(135deg, rgba(45, 80, 22, 0.1) 0%, rgba(218, 165, 32, 0.1) 100%);
            transform: scale(1.02);
        }

        .file-upload-area i {
            color: var(--agri-green);
            margin-bottom: 1rem;
        }

        .file-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 1px solid var(--agri-gold);
            border-radius: 10px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .file-item:hover {
            border-color: var(--agri-green);
            box-shadow: 0 2px 8px rgba(45, 80, 22, 0.15);
        }

        .category-select {
            background: white;
            border: 2px solid var(--agri-green);
        }

        .agri-form-section {
            background: rgba(255, 255, 255, 0.8);
            border: 2px solid var(--agri-gold);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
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

        @media (max-width: 768px) {
            .form-container {
                max-width: 100%;
                padding: 0 15px;
            }

            .form-header {
                padding: 2rem 1.5rem;
            }

            .form-header h2 {
                font-size: 1.6rem;
            }

            .form-header p {
                font-size: 1rem;
            }

            .card-body {
                padding: 2rem 1.5rem;
            }

            .btn-submit, .btn-cancel {
                width: 100%;
                margin-bottom: 0.5rem;
            }

            .file-upload-area {
                padding: 2rem 1.5rem;
                font-size: 0.9rem;
            }

            .file-upload-area h6 {
                font-size: 1.1rem;
            }

            .form-control, .form-select {
                font-size: 16px; /* Prevents zoom on iOS */
            }

            .agri-form-section {
                padding: 1rem;
                margin-bottom: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .form-header {
                padding: 1.5rem 1rem;
            }

            .form-header h2 {
                font-size: 1.4rem;
            }

            .form-header i {
                font-size: 3rem;
            }

            .card-body {
                padding: 1.5rem 1rem;
            }

            .form-label {
                font-size: 0.9rem;
            }

            .btn-submit, .btn-cancel {
                padding: 0.75rem 1.5rem;
                font-size: 1rem;
            }

            .alert {
                font-size: 0.9rem;
            }

            .file-upload-area {
                padding: 1.5rem 1rem;
            }

            .file-upload-area i {
                font-size: 1.5rem;
            }

            textarea.form-control {
                min-height: 120px;
            }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="form-card">
                    <div class="form-header text-center">
                        <i class="fas fa-plus-circle fa-3x mb-3"></i>
                        <h2><?php echo $edit_id > 0 ? 'Edit Patent Application' : 'New Patent Application'; ?></h2>
                        <p>Submit your agricultural innovation for patent protection</p>
                    </div>

                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">
                                            <i class="fas fa-heading me-2"></i>Patent Title *
                                        </label>
                                        <input type="text" class="form-control" id="title" name="title"
                                               placeholder="Enter patent title" required
                                               value="<?php echo $edit_data ? htmlspecialchars($edit_data['title']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="category" class="form-label">
                                            <i class="fas fa-tag me-2"></i>Category *
                                        </label>
                                        <select class="form-select" id="category" name="category" required>
                                            <option value="">Select a main category...</option>
                                            <optgroup label="Patent Categories">
                                                <?php foreach (array_keys($categories['patent_categories']) as $cat): ?>
                                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($edit_data && $edit_data['category'] == $cat) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($cat); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                            <optgroup label="Utility Model Categories">
                                                <?php foreach (array_keys($categories['utility_model_categories']) as $cat): ?>
                                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($edit_data && $edit_data['category'] == $cat) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($cat); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                            <optgroup label="Other IP Rights">
                                                <?php foreach ($categories['other_ip'] as $cat): ?>
                                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($edit_data && $edit_data['category'] == $cat) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($cat); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div id="utility-subcategory-container" class="mb-3" style="display:none;">
                                        <label for="utility_subcategory" class="form-label">Utility Model Subcategory</label>
                                        <select id="utility_subcategory" name="utility_subcategory" class="form-select">
                                            <option value="">Select a utility model subcategory</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12">
                                    <div id="subcategory-container" class="mb-3" style="display:none;">
                                        <label for="subcategory" class="form-label">Subcategory</label>
                                        <select id="subcategory" name="subcategory" class="form-select">
                                            <option value="">Select a subcategory</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label">
                                    <i class="fas fa-align-left me-2"></i>Detailed Description *
                                </label>
                                <textarea class="form-control" id="description" name="description" rows="6"
                                          placeholder="Provide a detailed description of your innovation, including technical specifications, benefits, and unique features..." required><?php echo $edit_data ? htmlspecialchars($edit_data['description']) : ''; ?></textarea>
                                <div class="form-text">Include technical details, methodology, and any unique aspects of your innovation.</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="fas fa-paperclip me-2"></i>Supporting Documents
                                </label>
                                <div class="file-upload-area" onclick="document.getElementById('documents').click()">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-3"></i>
                                    <h6>Click to upload files</h6>
                                    <p class="text-muted">PDF, DOC, DOCX, JPG, PNG (Max 5MB each)</p>
                                    <input type="file" id="documents" name="documents[]" multiple
                                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" style="display: none;">
                                </div>
                                <div id="file-list" class="mt-2"></div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="dashboard.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-submit text-white">
                                    <i class="fas fa-paper-plane me-2"></i>
                                    <?php echo $edit_id > 0 ? 'Update Application' : 'Submit Application'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload preview
        document.getElementById('documents').addEventListener('change', function(e) {
            const fileList = document.getElementById('file-list');
            fileList.innerHTML = '';

            for (let file of e.target.files) {
                const fileItem = document.createElement('div');
                fileItem.className = 'alert alert-info py-2';
                fileItem.innerHTML = `
                    <i class="fas fa-file me-2"></i>
                    <strong>${file.name}</strong> (${(file.size / 1024 / 1024).toFixed(2)} MB)
                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="removeFile(this)">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                fileList.appendChild(fileItem);
            }
        });

        function removeFile(button) {
            button.closest('.alert').remove();
        }

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();
            const category = document.getElementById('category').value;

            if (!title || !description || !category) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }

            if (description.length < 50) {
                e.preventDefault();
                alert('Please provide a more detailed description (minimum 50 characters).');
                return false;
            }
        });
    </script>
    <script>
        const allSubcategories = <?php echo json_encode($all_subcategories, JSON_UNESCAPED_UNICODE); ?>;
        const selectedSubcategory = "<?php echo $edit_data ? htmlspecialchars($edit_data['subcategory']) : ''; ?>";
        const categorySelect = document.getElementById('category');
        const subcategoryContainer = document.getElementById('subcategory-container');
        const subcategorySelect = document.getElementById('subcategory');

        function populateSubcategories() {
            const selectedCategory = categorySelect.value;
            // Clear previous options
            subcategorySelect.innerHTML = '<option value="">Select a subcategory...</option>';

            if (selectedCategory && allSubcategories[selectedCategory]) {
                const subcategories = allSubcategories[selectedCategory];
                if (subcategories.length > 0) {
                    subcategories.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item;
                        opt.textContent = item;
                        if (item === selectedSubcategory) {
                            opt.selected = true;
                        }
                        subcategorySelect.appendChild(opt);
                    });
                    subcategoryContainer.style.display = 'block';
                } else {
                    subcategoryContainer.style.display = 'none';
                }
            } else {
                subcategoryContainer.style.display = 'none';
            }
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', populateSubcategories);

            // On initial load, populate if a category is already selected
            if (categorySelect.value) {
                populateSubcategories();
            }
        }
    </script>
</body>
</html>
