<?php
require_once 'database.php';

echo "<h2>Current Users in Database:</h2>";
$sql = "SELECT id, name, email, role FROM users";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr><td>" . $row["id"]. "</td><td>" . $row["name"]. "</td><td>" . $row["email"]. "</td><td>" . $row["role"]. "</td></tr>";
    }
    echo "</table>";
} else {
    echo "No users found in the database.";
}
$conn->close();
?>