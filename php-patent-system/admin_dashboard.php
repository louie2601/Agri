<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$total_applications = 0;
$pending_applications = 0;
$approved_applications = 0;
$rejected_applications = 0;
$total_users = 0;

// Fetch statistics
$result = $conn->query("SELECT COUNT(*) as count FROM patent_applications");
if ($result) {
    $total_applications = $result->fetch_assoc()['count'];
}

$result = $conn->query("SELECT COUNT(*) as count FROM patent_applications WHERE status = 'pending'");
if ($result) {
    $pending_applications = $result->fetch_assoc()['count'];
}

$result = $conn->query("SELECT COUNT(*) as count FROM patent_applications WHERE status = 'approved'");
if ($result) {
    $approved_applications = $result->fetch_assoc()['count'];
}

$result = $conn->query("SELECT COUNT(*) as count FROM patent_applications WHERE status = 'rejected'");
if ($result) {
    $rejected_applications = $result->fetch_assoc()['count'];
}

$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $total_users = $result->fetch_assoc()['count'];
}

// Fetch unread notifications for the admin
$admin_id = $_SESSION['user_id'];
$notifications_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
$notifications_stmt->bind_param("i", $admin_id);
$notifications_stmt->execute();
$notifications_result = $notifications_stmt->get_result();
$notifications = $notifications_result->fetch_all(MYSQLI_ASSOC);
$notifications_stmt->close();

// Fetch monthly patent submission data for the last 12 months
$monthly_submissions = [];
$months = [];
$current_year = date('Y');
$current_month = date('n');

for ($i = 0; $i < 12; $i++) {
    $month_num = ($current_month - $i + 12 - 1) % 12 + 1;
    $year_num = $current_year - floor(($current_month - $i - 1) / 12);
    $month_name = date('M Y', mktime(0, 0, 0, $month_num, 1, $year_num));
    $months[] = $month_name;

    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM patent_applications WHERE YEAR(date_submitted) = ? AND MONTH(date_submitted) = ?");
    $stmt->bind_param("ii", $year_num, $month_num);
    $stmt->execute();
    $result = $stmt->get_result();
    $monthly_submissions[] = $result->fetch_assoc()['count'];
    $stmt->close();
}

// Reverse arrays to show oldest first
$months = array_reverse($months);
$monthly_submissions = array_reverse($monthly_submissions);

// Fetch most rated patent
$most_rated_patent = null;
$most_rated_stmt = $conn->prepare("
    SELECT 
        pr.patent_id, 
        pa.title, 
        AVG(pr.rating) as average_rating, 
        COUNT(pr.id) as review_count
    FROM patent_reviews pr
    JOIN patent_applications pa ON pr.patent_id = pa.id
    GROUP BY pr.patent_id, pa.title
    ORDER BY average_rating DESC, review_count DESC
    LIMIT 1
");
$most_rated_stmt->execute();
$most_rated_result = $most_rated_stmt->get_result();
if ($most_rated_result->num_rows > 0) {
    $most_rated_patent = $most_rated_result->fetch_assoc();
}
$most_rated_stmt->close();


$page_title = "Admin Dashboard";
include 'header.php';
?>

<div class="container mt-4">
    <h2 class="text-success mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
    <p class="lead">This is your dashboard. Here you can manage applications, users, and generate reports.</p>

    <div class="row text-center mb-4 justify-content-center">
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card bg-primary text-white shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Total Applications</h5>
                    <p class="card-text fs-3"><?php echo $total_applications; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card bg-warning text-dark shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Pending Applications</h5>
                    <p class="card-text fs-3"><?php echo $pending_applications; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card bg-success text-white shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Approved Applications</h5>
                    <p class="card-text fs-3"><?php echo $approved_applications; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card bg-danger text-white shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Rejected Applications</h5>
                    <p class="card-text fs-3"><?php echo $rejected_applications; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 mb-3">
            <div class="card bg-info text-white shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Total Users</h5>
                    <p class="card-text fs-3"><?php echo $total_users; ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card p-4 shadow-lg h-100">
                <h3 class="card-title text-success mb-4">Monthly Patent Submissions (Last 12 Months)</h3>
                <canvas id="monthlySubmissionsChart"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-4 shadow-lg h-100">
                <h3 class="card-title text-success mb-4">Most Rated Patent</h3>
                <?php if ($most_rated_patent): ?>
                    <h5><a href="view_patent.php?id=<?php echo $most_rated_patent['patent_id']; ?>"><?php echo htmlspecialchars($most_rated_patent['title']); ?></a></h5>
                    <p>Average Rating: <strong><?php echo htmlspecialchars($most_rated_patent['average_rating']); ?> / 5</strong></p>
                    <p>Total Reviews: <strong><?php echo htmlspecialchars($most_rated_patent['review_count']); ?></strong></p>
                    <a href="view_patent.php?id=<?php echo $most_rated_patent['patent_id']; ?>" class="btn btn-sm btn-primary">View Patent</a>
                <?php else: ?>
                    <p class="text-muted">No patents have been rated yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('monthlySubmissionsChart').getContext('2d');
        const monthlySubmissionsChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'Number of Submissions',
                    data: <?php echo json_encode($monthly_submissions); ?>,
                    backgroundColor: 'rgba(75, 192, 192, 0.6)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Patents'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Month'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Monthly Patent Submissions'
                    }
                }
            }
        });
    });
</script>

<?php include 'footer.php'; ?>