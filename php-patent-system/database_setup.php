<?php
require_once 'config.php';

// Connect to MySQL server without specifying a database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql_create_db = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if ($conn->query($sql_create_db) === TRUE) {
    echo "Database '" . DB_NAME . "' created or already exists.<br>";
} else {
    die("Error creating database: " . $conn->error);
}

// Close the initial connection
$conn->close();

// Reconnect to the newly created or existing database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('inventor', 'admin') NOT NULL DEFAULT 'inventor',
    organization VARCHAR(255),
    contact_info VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS patents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approval_date TIMESTAMP NULL,
    patent_number VARCHAR(255) NULL,
    feedback TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS patent_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patent_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    FOREIGN KEY (patent_id) REFERENCES patents(id)
);
";

if ($conn->multi_query($sql)) {
    echo "Tables created successfully!";
} else {
    echo "Error creating tables: " . $conn->error;
}

$conn->close();
?>