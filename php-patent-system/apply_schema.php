<?php
require_once 'config.php'; // For DB_HOST, DB_USER, DB_PASS, DB_NAME

// Read the SQL file
$sql_file = __DIR__ . '/database_schema.sql';
$sql_content = file_get_contents($sql_file);

if ($sql_content === false) {
    die("Error: Could not read SQL file: " . $sql_file);
}

// Connect to MySQL server (without specifying a database initially)
// This is because the SQL script itself contains DROP/CREATE DATABASE statements.
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected to MySQL server successfully.\n";
echo "Attempting to apply database schema from " . basename($sql_file) . "...\n";

// Execute the multi-query
if ($conn->multi_query($sql_content)) {
    $i = 0;
    do {
        if ($res = $conn->store_result()) {
            // Optional: process results if any (e.g., from SELECT statements)
            // while ($row = $res->fetch_assoc()) {
            //     print_r($row);
            // }
            $res->free();
        }
        $i++;
    } while ($conn->more_results() && $conn->next_result());

    echo "Database schema applied successfully!\n";
} else {
    echo "Error applying database schema: " . $conn->error . "\n";
}

$conn->close();
echo "Database connection closed.\n";
?>
