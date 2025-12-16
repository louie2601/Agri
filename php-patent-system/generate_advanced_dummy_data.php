<?php
// Increase execution time and memory limit for this complex script.
ini_set('max_execution_time', 1800); // 30 minutes
ini_set('memory_limit', '1024M');

require_once 'database.php';

// --- Configuration ---
$total_users = 10000;
$inventor_ratio = 0.3; // 30% of users will be inventors
$max_patents_per_inventor = 5;
$max_reviews_per_patent = 25; // User reviews (rating + comment)
$max_owners_per_patent = 3;
$max_docs_per_patent = 4;

// --- Load Centralized Categories ---
$categories_config = require __DIR__ . '/data/categories.php';

// --- Helper Functions ---
function print_message($message) {
    echo $message . "\n";
    flush(); // Flush output buffer to see progress in real-time
    ob_flush();
}

function get_random_date($start_date = '2021-01-01', $end_date = '2024-12-31') {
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

    // === Get Admin IDs ===
    $admin_result = $conn->query("SELECT id FROM users WHERE role = 'admin'");
    $admin_ids = [];
    while($row = $admin_result->fetch_assoc()) {
        $admin_ids[] = $row['id'];
    }
    if (empty($admin_ids)) {
        // If no admin, let's create one to prevent errors
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (name, email, password, role) VALUES ('Default Admin', 'admin@agripatent.com', '$admin_pass', 'admin')");
        $admin_ids[] = $conn->insert_id;
        print_message("No admin found. Created a default admin.");
    } else {
        print_message("Found " . count($admin_ids) . " admin user(s).");
    }


    // === 1. Generate Users ===
    print_message("\n[Phase 1/6] Generating " . $total_users . " users...");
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
    print_message("\n[Phase 2/6] Generating patent applications...");
    $patent_stmt = $conn->prepare("INSERT INTO patent_applications (user_id, title, description, category, subcategory, status, created_at, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Create a flat list of main categories to choose from
    $main_categories = array_merge(
        array_keys($categories_config['patent_categories']),
        array_keys($categories_config['utility_model_categories']),
        $categories_config['other_ip']
    );
    $all_subcategories = array_merge($categories_config['patent_categories'], $categories_config['utility_model_categories']);

    $patent_statuses = ['approved', 'under_review', 'rejected', 'submitted'];
    $lorem_ipsum = "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.";
    
    $all_patents = []; // Store all patent info
    $patents_created = 0;

    foreach ($inventor_ids as $inventor_id) {
        $num_patents = mt_rand(0, $max_patents_per_inventor);
        for ($j = 0; $j < $num_patents; $j++) {
            $title = "Patent " . ($patents_created + 1) . " by Inventor " . $inventor_id;
            
            // Select a random main category
            $category = $main_categories[array_rand($main_categories)];
            
            // Select a random subcategory if available for the chosen main category
            $subcategory = null;
            if (isset($all_subcategories[$category]) && !empty($all_subcategories[$category])) {
                $subcategory = $all_subcategories[$category][array_rand($all_subcategories[$category])];
            }

            $status = $patent_statuses[array_rand($patent_statuses)];
            $created_at = get_random_date();
            $approved_at = ($status == 'approved') ? get_random_date($created_at) : null;

            $patent_stmt->bind_param("isssssss", $inventor_id, $title, $lorem_ipsum, $category, $subcategory, $status, $created_at, $approved_at);
            $patent_stmt->execute();
            $patent_id = $conn->insert_id;
            $all_patents[] = ['id' => $patent_id, 'user_id' => $inventor_id, 'status' => $status];
            $patents_created++;
        }
    }
    $patent_stmt->close();
    print_message("Finished generating patents. Total created: " . $patents_created);

    // === 3. Generate Patent Owners, Documents, Admin Reviews, and Notifications ===
    print_message("\n[Phase 3/6] Generating owners, documents, reviews, and notifications for each patent...");
    $owner_stmt = $conn->prepare("INSERT INTO patent_owners (patent_application_id, owner_name, owner_contact) VALUES (?, ?, ?)");
    $doc_stmt = $conn->prepare("INSERT INTO documents (patent_application_id, filename, original_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
    $admin_review_stmt = $conn->prepare("INSERT INTO reviews (patent_application_id, admin_id, status, comments) VALUES (?, ?, ?, ?)");
    $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
    
    $processed_patents = 0;
    foreach($all_patents as $patent) {
        // -- Create Owners --
        $num_owners = mt_rand(1, $max_owners_per_patent);
        for ($k=0; $k < $num_owners; $k++) {
            $owner_name = "Co-Owner " . ($k+1) . " for Patent " . $patent['id'];
            $owner_contact = "987-654-" . str_pad($patent['id'] + $k, 4, '0', STR_PAD_LEFT);
            $owner_stmt->bind_param("iss", $patent['id'], $owner_name, $owner_contact);
            $owner_stmt->execute();
        }

        // -- Create Documents --
        $num_docs = mt_rand(1, $max_docs_per_patent);
        for ($k=0; $k < $num_docs; $k++) {
            $original_name = "document_" . $patent['id'] . "_" . $k . ".pdf";
            $filename = md5($original_name) . ".pdf";
            $filepath = "uploads/patents/" . $filename;
            $filetype = "application/pdf";
            $filesize = mt_rand(100000, 5000000);
            $doc_stmt->bind_param("issssi", $patent['id'], $filename, $original_name, $filepath, $filetype, $filesize);
            $doc_stmt->execute();
        }

        // -- Create Admin Review --
        if (in_array($patent['status'], ['approved', 'rejected'])) {
            $admin_id = $admin_ids[array_rand($admin_ids)];
            $comments = "The review committee has decided to " . $patent['status'] . " this application.";
            $admin_review_stmt->bind_param("isss", $patent['id'], $admin_id, $patent['status'], $comments);
            $admin_review_stmt->execute();

            // -- Create Notification for the inventor --
            $notification_title = "Your patent application has been " . $patent['status'];
            $notification_message = "Your patent application has been " . $patent['status'] . ". Click to view details.";
            $notification_type = ($patent['status'] == 'approved') ? 'success' : 'error';
            $link = "view_patent.php?id=" . $patent['id'];
            $notification_stmt->bind_param("issss", $patent['user_id'], $notification_title, $notification_message, $notification_type, $link);
            $notification_stmt->execute();
        }

        $processed_patents++;
        if ($processed_patents % 500 == 0) {
            print_message("... processed related data for " . $processed_patents . " patents.");
        }
    }
    $owner_stmt->close();
    $doc_stmt->close();
    $admin_review_stmt->close();
    $notification_stmt->close();
    print_message("Finished generating related patent data.");


    // === 4. Generate Patent Reviews (from public users) ===
    print_message("\n[Phase 4/6] Generating user reviews (comments/ratings)...");
    $review_stmt = $conn->prepare("INSERT INTO patent_reviews (patent_id, user_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?)");
    $comments = ["This is amazing!", "Great work on this.", "I have a question about the methodology.", "Interesting concept.", "Could be improved, but a good start."];
    $reviews_created = 0;
    
    $approved_patent_ids = array_map(function($p) { return $p['id']; }, array_filter($all_patents, function($p) { return $p['status'] == 'approved'; }));

    if (!empty($approved_patent_ids) && !empty($public_user_ids)) {
        foreach ($approved_patent_ids as $patent_id) {
            $num_reviews = mt_rand(0, $max_reviews_per_patent);
            $reviewed_by = [];
            for ($k = 0; $k < $num_reviews; $k++) {
                $user_id = $public_user_ids[array_rand($public_user_ids)];
                if(isset($reviewed_by[$user_id])) continue; // user can only review once

                $rating = mt_rand(1, 5);
                $comment_text = $comments[array_rand($comments)];
                $created_at = get_random_date();

                $review_stmt->bind_param("iiiss", $patent_id, $user_id, $rating, $comment_text, $created_at);
                $review_stmt->execute();
                $reviews_created++;
                $reviewed_by[$user_id] = true;
            }
        }
    }
    $review_stmt->close();
    print_message("Finished generating user reviews. Total created: " . $reviews_created);

    // === 5. Generate Audit Logs ===
    print_message("\n[Phase 5/6] Generating audit logs...");
    $audit_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $actions = ['CREATE', 'UPDATE', 'LOGIN_SUCCESS'];
    $tables = ['users', 'patent_applications', 'documents'];
    $audit_logs_created = 0;
    $total_audit_logs = $total_users * 2; // Create a couple of logs per user on average

    $all_user_ids = array_merge($inventor_ids, $public_user_ids);

    if(!empty($all_user_ids)) {
        for ($i=0; $i < $total_audit_logs; $i++) {
            $user_id = $all_user_ids[array_rand($all_user_ids)];
            $action = $actions[array_rand($actions)];
            $table = $tables[array_rand($tables)];
            $record_id = mt_rand(1, $total_users);
            $ip = "127.0.0.1";
            $new_values = '{"key":"value"}';
            
            $audit_stmt->bind_param("ississ", $user_id, $action, $table, $record_id, $new_values, $ip);
            $audit_stmt->execute();
            $audit_logs_created++;
        }
    }
    $audit_stmt->close();
    print_message("Finished generating audit logs. Total created: " . $audit_logs_created);


    // === 6. Final Count Verification ===
    print_message("\n[Phase 6/6] Verifying total records...");
    $total_records = 0;
    $tables_to_count = ['users', 'patent_applications', 'patent_owners', 'documents', 'reviews', 'patent_reviews', 'notifications', 'audit_logs'];
    foreach ($tables_to_count as $table) {
        $result = $conn->query("SELECT COUNT(*) as count FROM $table");
        $count = $result->fetch_assoc()['count'];
        print_message("- Total in '$table': $count");
        $total_records += $count;
    }


    // Commit transaction
    $conn->commit();
    print_message("\n--- All Data Generated and Committed Successfully! ---");
    print_message("--- Total records in all tables: " . $total_records . " ---");

} catch (Exception $e) {
    $conn->rollback();
    die("\n--- An error occurred! Transaction rolled back. ---\nError: " . $e->getMessage());
}

$conn->close();
echo "</pre>";
?>
