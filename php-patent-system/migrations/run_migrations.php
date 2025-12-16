<?php
// Migration runner - executes SQL files in the migrations/ directory
// Usage (PowerShell):
// php run_migrations.php

chdir(__DIR__);
require_once __DIR__ . '/../database.php';

if (!isset($conn) || !$conn) {
    echo "Database connection not available. Check database.php\n";
    exit(1);
}

$migrations_dir = __DIR__;
$files = glob($migrations_dir . '/*.sql');
sort($files, SORT_STRING);

// Ensure migrations table exists
$create = "CREATE TABLE IF NOT EXISTS migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL UNIQUE,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($create);

$applied_stmt = $conn->prepare("SELECT 1 FROM migrations WHERE filename = ? LIMIT 1");
$insert_stmt = $conn->prepare("INSERT INTO migrations (filename) VALUES (?)");

$applied_count = 0;
foreach ($files as $file) {
    $basename = basename($file);
    // Skip if file is this runner
    if ($basename === basename(__FILE__)) continue;

    // Check if applied
    $applied_stmt->bind_param('s', $basename);
    $applied_stmt->execute();
    $res = $applied_stmt->get_result();
    if ($res && $res->fetch_assoc()) {
        echo "Skipping already applied: $basename\n";
        continue;
    }

    echo "Applying migration: $basename...\n";
    $sql = file_get_contents($file);
    if ($sql === false) {
        echo "Failed to read $basename\n";
        exit(2);
    }

    // Run SQL using multi_query to allow multiple statements
    if (!$conn->multi_query($sql)) {
        echo "Error executing $basename: (" . $conn->errno . ") " . $conn->error . "\n";
        exit(3);
    }

    // Flush results
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());

    // Record migration as applied
    $insert_stmt->bind_param('s', $basename);
    if ($insert_stmt->execute()) {
        echo "Applied: $basename\n";
        $applied_count++;
    } else {
        echo "Failed to record migration $basename: (" . $conn->errno . ") " . $conn->error . "\n";
        exit(4);
    }
}

echo "Migrations complete. Applied: $applied_count\n";
exit(0);
