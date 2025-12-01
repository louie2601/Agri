<?php
session_start();
require_once 'database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $organization = $_POST['organization'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'inventor'; // Default to inventor if not set

    if ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "An account with this email address already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt->close();

            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, organization, contact) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $name, $email, $hashed_password, $role, $organization, $contact);

            if ($stmt->execute()) {
                $message = "Registration successful! You can now <a href='login.php' class='alert-link'>login</a>.";
            } else {
                $message = "Error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}
$page_title = "Register";
include 'header.php';
?>

<div class="slideshow-background"></div>
<div class="overlay"></div>

<div class="container d-flex flex-column justify-content-center align-items-center min-vh-100">
    <div class="card p-4 shadow-lg text-center" style="max-width: 500px;">
        <h2 class="card-title text-success mb-4">Register</h2>
        <?php if ($message): ?>
            <div class="alert alert-<?php echo (strpos($message, 'successful') !== false) ? 'success' : 'danger'; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <form action="register.php" method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3 text-start">
                        <label for="name" class="form-label">Name:</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3 text-start">
                        <label for="email" class="form-label">Email:</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3 text-start">
                        <label for="contact" class="form-label">Contact:</label>
                        <input type="text" id="contact" name="contact" class="form-control">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3 text-start">
                        <label for="organization" class="form-label">Organization:</label>
                        <input type="text" id="organization" name="organization" class="form-control">
                    </div>
                </div>
            </div>
            <div class="mb-3 text-start">
                <label for="role" class="form-label">Role:</label>
                <select id="role" name="role" class="form-select">
                    <option value="inventor">Inventor</option>
                    <option value="public">Public</option>
                </select>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3 text-start">
                        <label for="password" class="form-label">Password:</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3 text-start">
                        <label for="confirm_password" class="form-label">Confirm Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success w-100">Register</button>
        </form>
        <p class="mt-3">Already have an account? <a href="login.php" class="text-success">Login here</a>.</p>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const slideshowContainer = document.querySelector('.slideshow-background');
        const images = [
            "images/001_792_IMG_ANP-48386235.jpg",
            "images/Agricultural-Innovation.webp",
            "images/Digital-farming_Thumbnail-jpg.webp",
            "images/Smart-Farming-IoT-1200x600.png"
        ];

        images.forEach(image => {
            const imgElement = document.createElement('img');
            imgElement.src = image;
            slideshowContainer.appendChild(imgElement);
        });
    });
</script>

<?php include 'footer.php'; ?>