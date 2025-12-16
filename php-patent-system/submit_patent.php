<?php
session_start();
require_once 'database.php';
// Load centralized categories
$categories = include __DIR__ . '/data/categories.php';
// Merge all subcategory groups into one structure for the subcategory select
$all_subcategories = $categories['patent_categories'] + $categories['utility_model_categories'];
$all_subcategories['Other'] = $categories['other_ip'];

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'inventor') {
    header("Location: login.php");
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    // Top-level category and optional subcategory
    $category = $_POST['category'] ?? '';
    $subcategory = !empty($_POST['subcategory']) ? $_POST['subcategory'] : null;
    $declaration = isset($_POST['declaration']) ? 1 : 0;

    if (!$declaration) {
        $message = "You must agree to the declaration of originality.";
    } else {
        // Insert patent application into the database (store both category and subcategory if present)
        try {
            $stmt = $conn->prepare("INSERT INTO patent_applications (user_id, title, description, category, subcategory) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $user_id, $title, $description, $category, $subcategory);
        } catch (mysqli_sql_exception $e) {
            // If the DB doesn't have `subcategory` yet, fall back to inserting without it
            if (strpos($e->getMessage(), "Unknown column 'subcategory'") !== false || strpos($e->getMessage(), 'Unknown column') !== false) {
                // Notify (non-fatal) and retry without subcategory
                $message .= "Note: database schema missing 'subcategory' column. Inserting without subcategory. Please run migrations. ";
                $stmt = $conn->prepare("INSERT INTO patent_applications (user_id, title, description, category) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $user_id, $title, $description, $category);
            } else {
                // Unexpected DB error
                $message = "Database error: " . $e->getMessage();
                $stmt = null;
            }
        }

        if ($stmt && $stmt->execute()) {
            $patent_id = $stmt->insert_id;
            $stmt->close();

                // After creating the patent record, try to update additional fields if DB supports them
                $ip_status = $_POST['ip_status'] ?? 'proposed';
                $date_registered = !empty($_POST['date_registered']) ? $_POST['date_registered'] : null;
                $design_model = !empty($_POST['design_model']) ? $_POST['design_model'] : null;

                try {
                    $upd = $conn->prepare("UPDATE patent_applications SET ip_status = ?, date_registered = ?, design_model = ? WHERE id = ?");
                    $upd->bind_param('sssi', $ip_status, $date_registered, $design_model, $patent_id);
                    $upd->execute();
                    $upd->close();
                } catch (mysqli_sql_exception $e) {
                    // If columns don't exist, warn and continue
                    if (strpos($e->getMessage(), 'Unknown column') !== false) {
                        $message .= "Note: some new fields (ip_status/date_registered/design_model) are not present in the database. Run migrations to enable them.";
                    } else {
                        $message .= "Database error updating extra fields: " . $e->getMessage();
                    }
                }

                // Insert owners if provided
                if (!empty($_POST['owners']) && is_array($_POST['owners'])) {
                    try {
                        $owner_stmt = $conn->prepare("INSERT INTO patent_owners (patent_application_id, owner_name, owner_contact, owner_organization) VALUES (?, ?, ?, ?)");
                        foreach ($_POST['owners'] as $owner) {
                            $oname = $owner['name'] ?? null;
                            if (!$oname) continue; // skip empty
                            $ocontact = $owner['contact'] ?? null;
                            $oorg = $owner['organization'] ?? null;
                            $owner_stmt->bind_param('isss', $patent_id, $oname, $ocontact, $oorg);
                            $owner_stmt->execute();
                        }
                        $owner_stmt->close();
                    } catch (mysqli_sql_exception $e) {
                        if (strpos($e->getMessage(), 'doesn\'t exist') !== false || strpos($e->getMessage(), 'Unknown table') !== false) {
                            $message .= " Note: owners table not present; run migrations to enable multiple owners support.";
                        } else {
                            $message .= " Database error inserting owners: " . $e->getMessage();
                        }
                    }
                }

            // Handle file uploads
            if (isset($_FILES['supporting_files']) && count($_FILES['supporting_files']['name']) > 0) {
                $upload_dir = 'uploads/patents/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                foreach ($_FILES['supporting_files']['name'] as $key => $name) {
                    $file_tmp_name = $_FILES['supporting_files']['tmp_name'][$key];
                    $file_error = $_FILES['supporting_files']['error'][$key];

                    if ($file_error === UPLOAD_ERR_OK) {
                        $file_ext = pathinfo($name, PATHINFO_EXTENSION);
                        $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                        $file_path = $upload_dir . $new_file_name;

                        if (move_uploaded_file($file_tmp_name, $file_path)) {
                            $original_name = $_FILES['supporting_files']['name'][$key];
                            $file_type = $_FILES['supporting_files']['type'][$key];
                            $file_size = $_FILES['supporting_files']['size'][$key];

                            $file_stmt = $conn->prepare("INSERT INTO documents (patent_application_id, filename, original_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                            $file_stmt->bind_param("issssi", $patent_id, $new_file_name, $original_name, $file_path, $file_type, $file_size);
                            $file_stmt->execute();
                            $file_stmt->close();
                        } else {
                            $message .= "Failed to upload file: " . htmlspecialchars($name) . "<br>";
                        }
                    } else {
                        $message .= "Error uploading file " . htmlspecialchars($name) . ": " . $file_error . "<br>";
                    }
                }
            }
            $message = "Patent application submitted successfully! Your application ID is: " . $patent_id;

            // Notify all admins about the new submission
            $admin_users_stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
            $admin_users_stmt->execute();
            $admin_users_result = $admin_users_stmt->get_result();
            $admin_users = $admin_users_result->fetch_all(MYSQLI_ASSOC);
            $admin_users_stmt->close();

            $notification_title = "New Patent Submission";
            $notification_message = "A new patent application with title '" . htmlspecialchars($title) . "' has been submitted and requires review.";
            $notification_type = "info";
            $notification_link = "view_patent.php?id=" . $patent_id;

            $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
            foreach ($admin_users as $admin) {
                $notification_stmt->bind_param("issss", $admin['id'], $notification_title, $notification_message, $notification_type, $notification_link);
                $notification_stmt->execute();
            }
            $notification_stmt->close();

            // Redirect to the new patent's detail page
            header("Location: view_patent.php?id=" . $patent_id);
            exit();
        } else {
            $message = "Error submitting patent application: " . $stmt->error;
        }
    }
}


$page_title = "Submit New Application";
include 'header.php';
?>

<div class="container mt-4">
    <div class="card p-4 shadow-lg">
        <h2 class="card-title text-success mb-4">Submit New Patent Application</h2>
        <?php if ($message): ?>
            <div class="alert alert-<?php echo (strpos($message, 'Error') !== false || strpos($message, 'Failed') !== false) ? 'danger' : 'success'; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <form action="submit_patent.php" method="POST" enctype="multipart/form-data">
            <div class="mb-3 text-start">
                <label for="title" class="form-label">Invention Title:</label>
                <input type="text" id="title" name="title" class="form-control" required>
            </div>

            <div class="mb-3 text-start">
                <label for="description" class="form-label">Description / Abstract:</label>
                <textarea id="description" name="description" rows="10" class="form-control" required></textarea>
            </div>

            <div class="mb-3 text-start">
                <label for="category" class="form-label">Category:</label>
                <select id="category" name="category" class="form-select" required>
                    <option value="">Select Category</option>
                    <option value="Crop Variety">Crop Variety</option>
                    <option value="Machinery">Machinery</option>
                    <option value="Fertilizer">Fertilizer</option>
                    <option value="Technology">Technology</option>
                    <option value="Utility Model">Utility Model</option>
                    <option value="Other">Other</option>
                </select>
            </div>

                <div class="mb-3 text-start">
                    <label for="ip_status" class="form-label">IP Status:</label>
                    <select id="ip_status" name="ip_status" class="form-select">
                        <option value="proposed">Proposed</option>
                        <option value="patented">Patented</option>
                    </select>
                </div>

                <div class="mb-3 text-start">
                    <label for="date_registered" class="form-label">Date Registered (if patented):</label>
                    <input type="date" id="date_registered" name="date_registered" class="form-control">
                </div>

                <div class="mb-3 text-start">
                    <label for="design_model" class="form-label">Design / Model:</label>
                    <input type="text" id="design_model" name="design_model" class="form-control" placeholder="e.g. Design A, Model X (optional)">
                </div>

                <div class="mb-3 text-start">
                    <label class="form-label">Owner(s) / Author(s):</label>
                    <div id="owners-list">
                        <div class="owner-entry mb-2">
                            <input type="text" name="owners[0][name]" class="form-control mb-1" placeholder="Owner name" required>
                            <input type="text" name="owners[0][contact]" class="form-control mb-1" placeholder="Contact (optional)">
                            <input type="text" name="owners[0][organization]" class="form-control mb-1" placeholder="Organization (optional)">
                        </div>
                    </div>
                    <button type="button" id="add-owner" class="btn btn-sm btn-outline-secondary mt-2">Add another owner</button>
                    <div class="form-text">Add all owners/authors for this application.</div>
                </div>

            <div id="subcategory-container" class="mb-3 text-start" style="display:none;">
                <label for="subcategory" class="form-label">Subcategory:</label>
                <select id="subcategory" name="subcategory" class="form-select">
                    <option value="">Select a subcategory</option>
                </select>
                <div class="form-text">Choose a specific subcategory for more accurate categorization (optional).</div>
            </div>

            <div class="mb-3 text-start">
                <label for="supporting_files" class="form-label">Upload Supporting Files (PDF, images, etc.):</label>
                <input type="file" id="supporting_files" name="supporting_files[]" class="form-control" multiple>
            </div>

            <div class="form-check mb-3 text-start">
                <input type="checkbox" class="form-check-input" id="declaration" name="declaration" value="1" required>
                <label class="form-check-label" for="declaration">I declare that this application is original and I consent to its review.</label>
            </div>
            
            <button type="submit" class="btn btn-success w-100">Submit Application</button>
        </form>
        <p class="mt-3"><a href="inventor_dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a></p>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
// Merged subcategories data from PHP
const allSubcategories = <?php echo json_encode($all_subcategories, JSON_UNESCAPED_UNICODE); ?>;
const categorySelect = document.getElementById('category');
const subcategoryContainer = document.getElementById('subcategory-container');
const subcategorySelect = document.getElementById('subcategory');

function populateSubcategories() {
    subcategorySelect.innerHTML = '<option value="">Select a subcategory</option>';
    for (const group in allSubcategories) {
        const optgroup = document.createElement('optgroup');
        optgroup.label = group;
        allSubcategories[group].forEach(item => {
            const opt = document.createElement('option');
            opt.value = item;
            opt.textContent = item;
            optgroup.appendChild(opt);
        });
        subcategorySelect.appendChild(optgroup);
    }
}

categorySelect.addEventListener('change', function() {
    if (this.value && this.value !== '') {
        populateSubcategories();
        subcategoryContainer.style.display = 'block';
        subcategorySelect.required = false; // optional
    } else {
        subcategoryContainer.style.display = 'none';
        subcategorySelect.value = '';
    }
});

// Show on load if applicable
if (categorySelect.value && categorySelect.value !== '') {
    populateSubcategories();
    subcategoryContainer.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function () {
    const addOwnerBtn = document.getElementById('add-owner');
    const ownersList = document.getElementById('owners-list');
    let ownerIndex = 1;

    addOwnerBtn.addEventListener('click', function() {
        const newOwnerEntry = document.createElement('div');
        newOwnerEntry.className = 'owner-entry mb-3 border-top pt-2';
        
        newOwnerEntry.innerHTML = `
            <input type="text" name="owners[${ownerIndex}][name]" class="form-control mb-1" placeholder="Owner name" required>
            <input type="text" name="owners[${ownerIndex}][contact]" class="form-control mb-1" placeholder="Contact (optional)">
            <input type="text" name="owners[${ownerIndex}][organization]" class="form-control mb-1" placeholder="Organization (optional)">
            <button type="button" class="btn btn-sm btn-outline-danger remove-owner">Remove</button>
        `;
        
        ownersList.appendChild(newOwnerEntry);
        ownerIndex++;
    });

    // Event delegation for remove buttons
    ownersList.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('remove-owner')) {
            e.target.closest('.owner-entry').remove();
        }
    });
});
</script>