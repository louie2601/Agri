<?php
session_start();
require_once 'database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $name, $hashed_password, $role);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['role'] = $role;
            $_SESSION['name'] = $name;
            
            if ($role == 'admin') {
                header("Location: admin_dashboard.php");
            } elseif ($role == 'inventor') {
                header("Location: inventor_dashboard.php");
            } else {
                header("Location: public_dashboard.php");
            }
            exit();
        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "No user found with that email address.";
    }
    $stmt->close();
}
$page_title = "Login";
include 'header.php';
?>

<div class="slideshow-background"></div>
<div class="overlay"></div>

<div class="container d-flex flex-column justify-content-center align-items-center min-vh-100">
    <div class="card p-4 shadow-lg text-center" style="max-width: 600px;">
        <h2 class="card-title text-success mb-4">Login</h2>
        <?php if ($message): ?>
            <div class="alert alert-<?php echo (strpos($message, 'Invalid') !== false || strpos($message, 'No user') !== false) ? 'danger' : 'success'; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <div class="mb-3 text-start">
                <label for="email" class="form-label">Email:</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3 text-start">
                <label for="password" class="form-label">Password:</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success w-100">Login</button>
        </form>
        <p class="mt-3">Don't have an account? <a href="register.php" class="text-success">Register here</a>.</p>
        <p>Or, <a href="public_search.php" class="text-info">Search Public Patents</a>.</p>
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
