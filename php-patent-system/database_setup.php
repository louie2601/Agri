<?php
require_once 'config.php';

// --- Step 1: Connect to MySQL Server ---
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Step 2: Read the Master SQL Schema File ---
$sql_schema_file = __DIR__ . '/database_schema.sql';
if (!file_exists($sql_schema_file)) {
    die("Error: database_schema.sql file not found.");
}
$sql_script = file_get_contents($sql_schema_file);
if ($sql_script === false) {
    die("Error: Could not read database_schema.sql file.");
}

// Remove comments and split into individual queries
$sql_script = preg_replace('/--.*/', '', $sql_script);
$queries = explode(';', $sql_script);

// --- Step 3: Execute the SQL Script ---
$error_count = 0;
foreach ($queries as $query) {
    $query = trim($query);
    if (!empty($query)) {
        if ($conn->query($query)) {
            // Check for specific messages we want to show
            if (stripos($query, 'CREATE DATABASE') !== false) {
                echo "Database '" . DB_NAME . "' created or checked successfully.<br>";
                // Select the database for subsequent queries
                $conn->select_db(DB_NAME);
            }
            if (stripos($query, 'SELECT \'Database schema created successfully!\'') !== false) {
                 // The script itself prints messages, so we just let it run.
            }
        } else {
            // Don't die on error, just report it. Some errors are expected (like DROP DB if not exists) 
            // But we should report actual failures.
            if ($conn->error) { // Only show real errors
                 echo "Error executing query: " . $conn->error . "<br>";
                 $error_count++;
            }
        }
    }
}

// To handle the multi-query nature of the original script and get final SELECT results
// We can use multi_query for the final part of the script that has SELECTs
if ($conn->multi_query($sql_script)) {
    do {
        if ($result = $conn->store_result()) {
            while ($row = $result->fetch_assoc()) {
                // You can process and display results here if needed
            }
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}


if ($error_count === 0) {
    echo "Database setup completed successfully from database_schema.sql!";
} else {
    echo "Database setup encountered " . $error_count . " errors.";
}


$conn->close();
?>
