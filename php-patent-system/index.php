<?php
session_start();

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
    } elseif ($_SESSION['role'] == 'inventor') {
        header("Location: inventor_dashboard.php");
    } else {
        header("Location: public_dashboard.php");
    }
    exit();
}

$page_title = "Welcome";
include 'header.php';
?>

<div class="slideshow-background"></div>
<div class="overlay"></div>

<div class="container d-flex flex-column justify-content-center align-items-center min-vh-100">
    <div class="card p-5 shadow-lg text-center" style="max-width: 600px;">
        <h1 class="card-title text-success mb-3">Agricultural Patent & IP Registry System</h1>
        <p class="card-subtitle mb-4 text-muted">Your one-stop platform for managing and discovering agricultural innovations.</p>
        
        <div class="d-grid gap-3 mt-4">
            <a href="login.php" class="btn btn-success btn-lg"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
            <a href="register.php" class="btn btn-outline-success btn-lg"><i class="fas fa-user-plus me-2"></i>Register</a>
            <a href="public_search.php" class="btn btn-info btn-lg"><i class="fas fa-search me-2"></i>Search Public Patents</a>
        </div>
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