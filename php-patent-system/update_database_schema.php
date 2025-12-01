<?php
require_once 'database.php';

echo "<pre>";

// --- Create 'comments' table ---
$sql_comments = "
CREATE TABLE IF NOT EXISTS `comments` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `patent_id` INT(11) UNSIGNED NOT NULL,
  `user_id` INT(11) UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `patent_id` (`patent_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `comments_fk_patent` FOREIGN KEY (`patent_id`) REFERENCES `patent_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

echo "Attempting to create 'comments' table...\n";
if ($conn->query($sql_comments) === TRUE) {
    echo "'comments' table created successfully or already exists.\n";
} else {
    echo "Error creating 'comments' table: " . $conn->error . "\n";
}

// --- Create 'ratings' table ---
$sql_ratings = "
CREATE TABLE IF NOT EXISTS `ratings` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `patent_id` INT(11) UNSIGNED NOT NULL,
  `user_id` INT(11) UNSIGNED NOT NULL,
  `rating` TINYINT(1) NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `patent_user_rating` (`patent_id`, `user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ratings_fk_patent` FOREIGN KEY (`patent_id`) REFERENCES `patent_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

echo "\nAttempting to create 'ratings' table...\n";
if ($conn->query($sql_ratings) === TRUE) {
    echo "'ratings' table created successfully or already exists.\n";
} else {
    echo "Error creating 'ratings' table: " . $conn->error . "\n";
}

$conn->close();

echo "\nDatabase schema update process complete.\n";
echo "</pre>";
?>