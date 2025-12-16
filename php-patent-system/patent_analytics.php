<?php
session_start();
require_once 'database.php';

// Ensure the user is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// --- Data Fetching ---
// Fetch yearly patent submission data from 2021 to 2025
$yearly_data_query = "
    SELECT 
        YEAR(date_submitted) as year, 
        COUNT(id) as count 
    FROM patent_applications 
    WHERE YEAR(date_submitted) BETWEEN 2021 AND 2025 
    GROUP BY YEAR(date_submitted) 
    ORDER BY year ASC;
";

$result = $conn->query($yearly_data_query);

$labels = [];
$data = [];

if ($result) {
    // Initialize years with 0 counts
    for ($year = 2021; $year <= 2025; $year++) {
        $labels[] = $year;
        $data[$year] = 0;
    }
    // Fill in counts from the database
    while ($row = $result->fetch_assoc()) {
        $data[(int)$row['year']] = (int)$row['count'];
    }
}

// Convert the associative array to a simple indexed array for Chart.js
$chart_data = array_values($data);

$page_title = "Patent Analytics";
include 'header.php';
?>

<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h2 class="h5 mb-0">Yearly Patent Submissions (2021-2025)</h2>
        </div>
        <div class="card-body">
            <p>This chart displays the total number of patent applications submitted each year.</p>
            <div style="width: 100%; max-width: 900px; margin: auto;">
                <canvas id="yearlyPatentsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<!-- Include Chart.js from a CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('yearlyPatentsChart').getContext('2d');
    
    // Data from PHP
    const labels = <?php echo json_encode($labels); ?>;
    const data = <?php echo json_encode($chart_data); ?>;

    const yearlyChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Number of Submitted Patents',
                data: data,
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1,
                hoverBackgroundColor: 'rgba(40, 167, 69, 0.9)',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Patents'
                    },
                    ticks: {
                        // Ensure only whole numbers are shown on the y-axis
                        precision: 0
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Year'
                    }
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += context.parsed.y + ' patents';
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });
});
</script>
