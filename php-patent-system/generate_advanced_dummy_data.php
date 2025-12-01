<?php
// Increase execution time and memory limit for this complex script.
ini_set('max_execution_time', 600); // 10 minutes
ini_set('memory_limit', '512M');

require_once 'database.php';

// --- Configuration ---
$total_users = 10000;
$inventor_ratio = 0.3; // 30% of users will be inventors
$max_patents_per_inventor = 5;
$max_comments_per_patent = 10;
$max_ratings_per_patent = 25;

// --- Helper Functions ---
function print_message($message) {
    echo $message . "\n";
    flush(); // Flush output buffer to see progress in real-time
    ob_flush();
}

function get_random_date($start_date = '2023-01-01', $end_date = '2025-11-23') {
    $min = strtotime($start_date);
    $max = strtotime($end_date);
    $rand_time = mt_rand($min, $max);
    return date('Y-m-d H:i:s', $rand_time);
}

// Start Output
echo "<pre>";
print_message("--- Starting Advanced Dummy Data Generation ---");

try {
    $conn->begin_transaction();

    // === 1. Generate Users ===
    print_message("\n[Phase 1/4] Generating " . $total_users . " users...");
    $user_stmt = $conn->prepare("INSERT INTO users (name, email, password, role, organization, contact) VALUES (?, ?, ?, ?, ?, ?)");
    $password_hash = password_hash('password123', PASSWORD_DEFAULT);
    
    $inventor_ids = [];
    $public_user_ids = [];

    for ($i = 1; $i <= $total_users; $i++) {
        $role = (mt_rand(1, 100) / 100.0 <= $inventor_ratio) ? 'inventor' : 'public';
        $name = ucfirst($role) . ' ' . $i;
        $email = strtolower(str_replace(' ', '', $name)) . '@example.com';
        $organization = 'Org ' . $i;
        $contact = '123-456-' . str_pad($i, 4, '0', STR_PAD_LEFT);

        $user_stmt->bind_param("ssssss", $name, $email, $password_hash, $role, $organization, $contact);
        $user_stmt->execute();
        
        $user_id = $conn->insert_id;
        if ($role == 'inventor') {
            $inventor_ids[] = $user_id;
        } else {
            $public_user_ids[] = $user_id;
        }

        if ($i % 500 == 0) {
            print_message("... " . $i . " users inserted.");
        }
    }
    $user_stmt->close();
    print_message("Finished generating users. Total Inventors: " . count($inventor_ids) . ", Total Public Users: " . count($public_user_ids));

    // === 2. Generate Patent Applications ===
    print_message("\n[Phase 2/4] Generating patent applications...");
    $patent_stmt = $conn->prepare("INSERT INTO patent_applications (user_id, title, description, category, status, created_at, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $patent_categories = ['Crop Variety', 'Machinery', 'Fertilizer', 'Technology', 'Other'];
    $patent_statuses = ['approved', 'pending', 'rejected'];
    $lorem_ipsum = "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.";
    
    $approved_patent_ids = [];
    $patents_created = 0;

    foreach ($inventor_ids as $inventor_id) {
        $num_patents = mt_rand(0, $max_patents_per_inventor);
        for ($j = 0; $j < $num_patents; $j++) {
            $title = "Patent " . ($patents_created + 1) . " by Inventor " . $inventor_id;
            $description = $lorem_ipsum;
            $category = $patent_categories[array_rand($patent_categories)];
            $status = $patent_statuses[array_rand($patent_statuses)];
            $created_at = get_random_date();
            $approved_at = ($status == 'approved') ? get_random_date($created_at) : null;

            $patent_stmt->bind_param("issssss", $inventor_id, $title, $description, $category, $status, $created_at, $approved_at);
            $patent_stmt->execute();
            $patents_created++;

            if ($status == 'approved') {
                $approved_patent_ids[] = $conn->insert_id;
            }
        }
    }
    $patent_stmt->close();
    print_message("Finished generating patents. Total created: " . $patents_created . ". Total approved: " . count($approved_patent_ids));

    // === 3. Generate Comments ===
    print_message("\n[Phase 3/4] Generating comments...");
    $comment_stmt = $conn->prepare("INSERT INTO comments (patent_id, user_id, comment, created_at) VALUES (?, ?, ?, ?)");
    $comments = ["This is amazing!", "Great work on this.", "I have a question about the methodology.", "Interesting concept.", "Could be improved, but a good start."];
    $comments_created = 0;

    if (!empty($approved_patent_ids) && !empty($public_user_ids)) {
        foreach ($approved_patent_ids as $patent_id) {
            $num_comments = mt_rand(0, $max_comments_per_patent);
            for ($k = 0; $k < $num_comments; $k++) {
                $user_id = $public_user_ids[array_rand($public_user_ids)];
                $comment_text = $comments[array_rand($comments)];
                $created_at = get_random_date();

                $comment_stmt->bind_param("iiss", $patent_id, $user_id, $comment_text, $created_at);
                $comment_stmt->execute();
                $comments_created++;
            }
        }
    }
    $comment_stmt->close();
    print_message("Finished generating comments. Total created: " . $comments_created);

    // === 4. Generate Ratings ===
    print_message("\n[Phase 4/4] Generating ratings...");
    // Assuming a 'ratings' table exists
    $rating_stmt = $conn->prepare("INSERT INTO ratings (patent_id, user_id, rating, created_at) VALUES (?, ?, ?, ?)");
    $ratings_created = 0;

    if (!empty($approved_patent_ids) && !empty($public_user_ids)) {
        foreach ($approved_patent_ids as $patent_id) {
            $num_ratings = mt_rand(0, $max_ratings_per_patent);
            $rated_by_users = [];
            for ($l = 0; $l < $num_ratings; $l++) {
                $user_id = $public_user_ids[array_rand($public_user_ids)];
                // Ensure a user doesn't rate the same patent twice
                if (in_array($user_id, $rated_by_users)) {
                    continue;
                }
                $rated_by_users[] = $user_id;

                $rating = mt_rand(1, 5);
                $created_at = get_random_date();

                $rating_stmt->bind_param("iiis", $patent_id, $user_id, $rating, $created_at);
                $rating_stmt->execute();
                $ratings_created++;
            }
        }
    }
    $rating_stmt->close();
    print_message("Finished generating ratings. Total created: " . $ratings_created);

    // Commit transaction
    $conn->commit();
    print_message("\n--- All Data Generated and Committed Successfully! ---");

} catch (Exception $e) {
    $conn->rollback();
    die("\n--- An error occurred! Transaction rolled back. ---\\nError: " . $e->getMessage());
}

$conn->close();
echo "</pre>";
?>
