<?php
// Apply the full database schema (database_schema.sql) to the MySQL instance
// Usage (PowerShell):
// php apply_schema.php

chdir(__DIR__);
require_once __DIR__ . '/../database.php';

if (!isset($conn) || !$conn) {
    echo "Database connection not available. Check database.php\n";
    exit(1);
}

$schemaFile = __DIR__ . '/../database_schema.sql';
if (!file_exists($schemaFile)) {
    echo "Schema file not found at: $schemaFile\n";
    exit(2);
}

echo "Applying schema from: $schemaFile\n";
$sql = file_get_contents($schemaFile);
if ($sql === false) {
    echo "Failed to read schema file.\n";
    exit(3);
}

// Execute the SQL (multi-statement)
if (!$conn->multi_query($sql)) {
    echo "Error executing schema: (" . $conn->errno . ") " . $conn->error . "\n";
    exit(4);
}

// Flush all results
do {
    if ($result = $conn->store_result()) {
        $result->free();
    }
} while ($conn->more_results() && $conn->next_result());

echo "Schema applied successfully.\n";
exit(0);
