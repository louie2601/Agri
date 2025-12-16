<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$patent_id = $_GET['id'] ?? null;
$patent = null;
$files = [];
$message = '';

if ($patent_id) {
    // Fetch patent details
    $stmt = $conn->prepare("SELECT p.*, u.name as inventor_name, u.email as inventor_email, (SELECT comments FROM reviews WHERE patent_application_id = p.id ORDER BY reviewed_at DESC LIMIT 1) as feedback FROM patent_applications p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->bind_param("i", $patent_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $patent = $result->fetch_assoc();
    $stmt->close();

    if ($patent) {

        // Check if the logged-in user is the inventor or an admin

        if ($_SESSION['role'] == 'inventor' && $patent['user_id'] != $_SESSION['user_id']) {

            // Inventor trying to view another inventor's patent

            header("Location: inventor_dashboard.php");

            exit();

        }

    

        // Fetch associated files

        $file_stmt = $conn->prepare("SELECT file_path FROM documents WHERE patent_application_id = ?");

        $file_stmt->bind_param("i", $patent_id);

        $file_stmt->execute();

        $file_result = $file_stmt->get_result();

        while ($row = $file_result->fetch_assoc()) {

            $files[] = $row;

        }

        $file_stmt->close();

    
        // Fetch owners
        $owners = [];
        $owner_stmt = $conn->prepare("SELECT * FROM patent_owners WHERE patent_application_id = ?");
        $owner_stmt->bind_param("i", $patent_id);
        $owner_stmt->execute();
        $owner_result = $owner_stmt->get_result();
        while ($row = $owner_result->fetch_assoc()) {
            $owners[] = $row;
        }
        $owner_stmt->close();

        // Fetch existing admin reviews

        $admin_reviews = [];

        $admin_review_stmt = $conn->prepare("SELECT r.*, u.name as reviewer_name FROM reviews r JOIN users u ON r.admin_id = u.id WHERE r.patent_application_id = ? ORDER BY r.reviewed_at DESC");

        $admin_review_stmt->bind_param("i", $patent_id);

        $admin_review_stmt->execute();

        $admin_review_result = $admin_review_stmt->get_result();

        while ($row = $admin_review_result->fetch_assoc()) {

            $admin_reviews[] = $row;

        }

        $admin_review_stmt->close();

    

        // Fetch existing public reviews and calculate average rating

        $public_reviews = [];

        $average_rating = 0;

        $user_has_reviewed = false; // To check if the current user has already reviewed this patent

    

        $public_review_stmt = $conn->prepare("SELECT pr.*, u.name as reviewer_name FROM patent_reviews pr JOIN users u ON pr.user_id = u.id WHERE pr.patent_id = ? ORDER BY pr.created_at DESC");

        $public_review_stmt->bind_param("i", $patent_id);

        $public_review_stmt->execute();

        $public_review_result = $public_review_stmt->get_result();

    

        $total_rating = 0;

        $review_count = 0;

    

        while ($row = $public_review_result->fetch_assoc()) {

            $public_reviews[] = $row;

            $total_rating += $row['rating'];

            $review_count++;

            if (isset($_SESSION['user_id']) && $row['user_id'] == $_SESSION['user_id']) {

                $user_has_reviewed = true;

            }

        }

    

        if ($review_count > 0) {

            $average_rating = round($total_rating / $review_count, 1);

        }

        $public_review_stmt->close();

    } else {

        $message = "Patent not found.";

    }
} else {
    $message = "No patent ID provided.";
}

$page_title = "View Patent";
include 'header.php';
?>

    <div class="container" style="max-width: 800px;">
        <h2>Patent Application Details</h2>
        <?php
        if (isset($_SESSION['message'])) {
            $message_type = $_SESSION['message_type'] ?? 'info';
            echo '<div class="alert alert-' . $message_type . '" role="alert">' . $_SESSION['message'] . '</div>';
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
        }
        if ($message): ?>
            <p class="error-message"><?php echo $message; ?></p>
        <?php endif; ?>

        <?php if ($patent): ?>
            <div class="patent-details-card">
                <h3><?php echo htmlspecialchars($patent['title']); ?></h3>
                <p><strong>Inventor:</strong> <?php echo htmlspecialchars($patent['inventor_name']); ?> (<?php echo htmlspecialchars($patent['inventor_email']); ?>)</p>
                
                <!-- Display Owners -->
                <?php if (!empty($owners)): ?>
                    <p><strong>Owner(s) / Author(s):</strong></p>
                    <ul>
                        <?php foreach ($owners as $owner): ?>
                            <li>
                                <?php echo htmlspecialchars($owner['owner_name']); ?>
                                <?php if (!empty($owner['owner_organization'])): ?>
                                    <em>(<?php echo htmlspecialchars($owner['owner_organization']); ?>)</em>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <p><strong>IP Status:</strong> <?php echo htmlspecialchars(ucfirst($patent['ip_status'])); ?></p>
                <?php if ($patent['date_registered'] && $patent['date_registered'] != '0000-00-00'): ?>
                    <p><strong>Date Registered:</strong> <?php echo date('F j, Y', strtotime($patent['date_registered'])); ?></p>
                <?php endif; ?>

                <p><strong>Category:</strong> <?php echo htmlspecialchars($patent['category']); ?></p>
                <p><strong>Status:</strong> <span class="status <?php echo $patent['status']; ?>"><?php echo htmlspecialchars($patent['status']); ?></span></p>
                <p><strong>Submission Date:</strong> <?php echo htmlspecialchars($patent['date_submitted']); ?></p>
                <?php if ($patent['approved_at']): ?>
                    <p><strong>Approval/Rejection Date:</strong> <?php echo htmlspecialchars($patent['approved_at']); ?></p>
                <?php endif; ?>
                <?php if ($patent['patent_registration_number']): ?>
                    <p><strong>Patent Number:</strong> <?php echo htmlspecialchars($patent['patent_registration_number']); ?></p>
                <?php endif; ?>
                <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($patent['description'])); ?></p>
                <?php if ($patent['feedback']): ?>
                    <p><strong>Admin Feedback:</strong><br><?php echo nl2br(htmlspecialchars($patent['feedback'])); ?></p>
                <?php endif; ?>

                <h4>Supporting Files:</h4>
                <?php if (!empty($files)): ?>
                    <ul class="file-list">
                        <?php foreach ($files as $file): ?>
                            <li><a href="<?php echo htmlspecialchars($file['file_path']); ?>" target="_blank"><?php echo basename(htmlspecialchars($file['file_path'])); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No supporting files uploaded.</p>
                <?php endif; ?>
            </div>

            <!-- Average Rating Display -->
            <?php if ($patent && $average_rating > 0): ?>
                <div class="card mb-4 p-3 shadow-sm">
                    <h5>Average Rating: 
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="fa fa-star <?php echo ($i <= $average_rating) ? 'checked' : ''; ?>"></span>
                        <?php endfor; ?>
                        (<?php echo $average_rating; ?> / 5)
                    </h5>
                </div>
            <?php endif; ?>

            <!-- Review Submission Form -->
            <?php if ($patent && isset($_SESSION['user_id']) && $_SESSION['role'] != 'admin' && $_SESSION['user_id'] != $patent['user_id'] && !$user_has_reviewed): ?>
                <div class="card mb-4 p-3 shadow-sm">
                    <h4 class="mb-3">Submit Your Review</h4>
                    <form action="submit_review.php" method="POST">
                        <input type="hidden" name="patent_id" value="<?php echo $patent['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                        <div class="mb-3">
                            <label for="rating" class="form-label">Rating:</label>
                            <div class="star-rating mb-2">
                                <span class="fa fa-star" data-rating="1"></span>
                                <span class="fa fa-star" data-rating="2"></span>
                                <span class="fa fa-star" data-rating="3"></span>
                                <span class="fa fa-star" data-rating="4"></span>
                                <span class="fa fa-star" data-rating="5"></span>
                            </div>
                            <input type="hidden" name="rating" id="rating" value="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="comment" class="form-label">Comment:</label>
                            <textarea name="comment" id="comment" class="form-control" rows="4" placeholder="Share your thoughts on this invention..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Review</button>                    </form>
                </div>
            <?php elseif ($user_has_reviewed): ?>
                <div class="alert alert-info mb-4" role="alert">
                    You have already reviewed this patent.
                </div>
            <?php endif; ?>



            <!-- Admin Reviews Display -->
            <?php if (!empty($admin_reviews)): ?>
                <div class="card mb-4 p-3 shadow-sm">
                    <h4 class="mb-3">Admin Reviews (<?php echo count($admin_reviews); ?>)</h4>
                    <?php foreach ($admin_reviews as $review): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <p class="mb-1">
                                <strong><?php echo htmlspecialchars($review['reviewer_name']); ?></strong> reviewed on <?php echo date('M d, Y', strtotime($review['reviewed_at'])); ?>
                            </p>
                            <p class="mb-1">
                                <strong>Status:</strong> 
                                <span class="badge 
                                    <?php 
                                        if ($review['status'] == 'approved') echo 'bg-success';
                                        else if ($review['status'] == 'rejected') echo 'bg-danger';
                                        else echo 'bg-warning text-dark';
                                    ?>">
                                    <?php echo htmlspecialchars($review['status']); ?>
                                </span>
                            </p>
                            <?php if (!empty($review['comments'])): ?>
                                <p class="mb-0"><strong>Comments:</strong><br><?php echo nl2br(htmlspecialchars($review['comments'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-4" role="alert">
                    No admin reviews yet.
                </div>
            <?php endif; ?>

            <!-- Public Reviews Display -->
            <?php if (!empty($public_reviews)): ?>
                <div class="card mb-4 p-3 shadow-sm">
                    <h4 class="mb-3">Public Reviews (<?php echo count($public_reviews); ?>)</h4>
                    <?php foreach ($public_reviews as $review): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <p class="mb-1">
                                <strong><?php echo htmlspecialchars($review['reviewer_name']); ?></strong> rated 
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="fa fa-star <?php echo ($i <= $review['rating']) ? 'checked' : ''; ?>"></span>
                                <?php endfor; ?>
                                (<?php echo $review['rating']; ?>/5) on <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                            </p>
                            <?php if (!empty($review['comment'])): ?>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-4" role="alert">
                    No public reviews yet. Be the first to review this patent!
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <a href="javascript:history.back()" class="btn btn-secondary">Back</a>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const starRatingContainer = document.querySelector('.star-rating');
            const stars = starRatingContainer ? starRatingContainer.querySelectorAll('.fa-star') : [];
            const hiddenRatingInput = document.getElementById('rating');
            let currentRating = 0;

            if (starRatingContainer) {
                stars.forEach(star => {
                    star.addEventListener('mouseover', function() {
                        resetStars();
                        const ratingValue = parseInt(this.dataset.rating);
                        highlightStars(ratingValue);
                    });

                    star.addEventListener('mouseout', function() {
                        resetStars();
                        highlightStars(currentRating);
                    });

                    star.addEventListener('click', function() {
                        currentRating = parseInt(this.dataset.rating);
                        hiddenRatingInput.value = currentRating;
                        highlightStars(currentRating);
                    });
                });
            }

            function highlightStars(rating) {
                stars.forEach(star => {
                    if (parseInt(star.dataset.rating) <= rating) {
                        star.classList.add('checked');
                    }
                });
            }

            function resetStars() {
                stars.forEach(star => {
                    star.classList.remove('checked');
                });
            }
        });
    </script>
<?php include 'footer.php'; ?>
<?php $conn->close(); ?>