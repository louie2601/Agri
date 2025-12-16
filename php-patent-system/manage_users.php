<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = '';

// Handle user actions (add, update, delete/suspend)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == 'add_user') {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        $organization = $_POST['organization'];
        $contact = $_POST['contact'];

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, organization, contact) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $email, $password, $role, $organization, $contact);
        if ($stmt->execute()) {
            $message = "User added successfully!";
        } else {
            $message = "Error adding user: " . $stmt->error;
        }
        $stmt->close();
    } elseif ($action == 'update_user') {
        $user_id = $_POST['user_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $organization = $_POST['organization'];
        $contact = $_POST['contact'];

        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, organization = ?, contact = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $name, $email, $role, $organization, $contact, $user_id);
        if ($stmt->execute()) {
            $message = "User updated successfully!";
        } else {
            $message = "Error updating user: " . $stmt->error;
        }
        $stmt->close();
    } elseif ($action == 'delete_user') { // Simple delete for now, can be 'suspend' later
        $user_id = $_POST['user_id'];
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "User deleted successfully!";
        } else {
            $message = "Error deleting user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Pagination settings
$records_per_page = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total number of users for pagination
$total_records_result = $conn->query("SELECT COUNT(id) AS total FROM users");
$total_records = $total_records_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Fetch users for the current page
$users = [];
$stmt = $conn->prepare("SELECT id, name, email, role, organization, contact FROM users ORDER BY name ASC LIMIT ? OFFSET ?");
$stmt->bind_param("ii", $records_per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
} else {
    $message = "Error fetching users: " . $conn->error;
}
$stmt->close();

$page_title = "Manage Users";
include 'header.php';
?>

<div class="container mt-4">
    <h2 class="text-success mb-4">Manage Users</h2>
    <?php if ($message): ?>
        <div class="alert alert-<?php echo (strpos($message, 'Error') !== false) ? 'danger' : 'success'; ?>" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <button type="button" class="btn btn-success mb-4" data-bs-toggle="modal" data-bs-target="#addUserModal">
        Add New User
    </button>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="manage_users.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_user">
                        <div class="mb-3">
                            <label for="add_name" class="form-label">Name:</label>
                            <input type="text" id="add_name" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_email" class="form-label">Email:</label>
                            <input type="email" id="add_email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_password" class="form-label">Password:</label>
                            <input type="password" id="add_password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_role" class="form-label">Role:</label>
                            <select id="add_role" name="role" class="form-select">
                                <option value="inventor">Inventor</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="add_organization" class="form-label">Organization:</label>
                            <input type="text" id="add_organization" name="organization" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="add_contact" class="form-label">Contact:</label>
                            <input type="text" id="add_contact" name="contact" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <h3 class="text-primary mb-3">Existing Users</h3>
    <?php if (empty($users)): ?>
        <div class="alert alert-info" role="alert">
            No users found.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Organization</th>
                        <th>Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo htmlspecialchars($user['organization']); ?></td>
                            <td><?php echo htmlspecialchars($user['contact']); ?></td>
                            <td>
                                <button type="button" class="btn btn-primary btn-sm me-1 editUserBtn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editUserModal"
                                        data-user-id="<?php echo $user['id']; ?>"
                                        data-user-name="<?php echo htmlspecialchars($user['name']); ?>"
                                        data-user-email="<?php echo htmlspecialchars($user['email']); ?>"
                                        data-user-role="<?php echo htmlspecialchars($user['role']); ?>"
                                        data-user-organization="<?php echo htmlspecialchars($user['organization']); ?>"
                                        data-user-contact="<?php echo htmlspecialchars($user['contact']); ?>">
                                    Edit
                                </button>
                                <form action="manage_users.php" method="POST" class="d-inline">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="action" value="delete_user" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?');">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <!-- Previous Button -->
                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                </li>

                <?php
                // Page number links logic
                $window = 2; // Number of pages to show around the current page
                for ($i = 1; $i <= $total_pages; $i++):
                    // Show first page, last page, and pages within the window
                    if ($i == 1 || $i == $total_pages || ($i >= $page - $window && $i <= $page + $window)):
                ?>
                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php
                    // Add ellipsis if there's a gap
                    elseif ($i == $page - $window - 1 || $i == $page + $window + 1):
                ?>
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php
                    endif;
                endfor;
                ?>

                <!-- Next Button -->
                <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                </li>
            </ul>
        </nav>

    <?php endif; ?>
    
</div>

<!-- Single Edit User Modal (placed outside the loop) -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="manage_users.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_user">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Name:</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email:</label>
                        <input type="email" id="edit_email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_role" class="form-label">Role:</label>
                        <select id="edit_role" name="role" class="form-select">
                            <option value="inventor">Inventor</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_organization" class="form-label">Organization:</label>
                        <input type="text" id="edit_organization" name="organization" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="edit_contact" class="form-label">Contact:</label>
                        <input type="text" id="edit_contact" name="contact" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const editUserModal = document.getElementById('editUserModal');
    editUserModal.addEventListener('show.bs.modal', function (event) {
        // Button that triggered the modal
        const button = event.relatedTarget;
        
        // Extract info from data-* attributes
        const userId = button.getAttribute('data-user-id');
        const userName = button.getAttribute('data-user-name');
        const userEmail = button.getAttribute('data-user-email');
        const userRole = button.getAttribute('data-user-role');
        const userOrganization = button.getAttribute('data-user-organization');
        const userContact = button.getAttribute('data-user-contact');
        
        // Update the modal's content.
        const modalTitle = editUserModal.querySelector('.modal-title');
        const modalUserIdInput = editUserModal.querySelector('#edit_user_id');
        const modalNameInput = editUserModal.querySelector('#edit_name');
        const modalEmailInput = editUserModal.querySelector('#edit_email');
        const modalRoleSelect = editUserModal.querySelector('#edit_role');
        const modalOrganizationInput = editUserModal.querySelector('#edit_organization');
        const modalContactInput = editUserModal.querySelector('#edit_contact');
        
        modalTitle.textContent = 'Edit User: ' + userName;
        modalUserIdInput.value = userId;
        modalNameInput.value = userName;
        modalEmailInput.value = userEmail;
        modalRoleSelect.value = userRole;
        modalOrganizationInput.value = userOrganization;
        modalContactInput.value = userContact;
    });
});
</script>