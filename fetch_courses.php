<?php
include 'db.php'; // Ensure this contains your database connection

$sql = "SELECT DISTINCT course FROM voters ORDER BY course ASC";
$result = $conn->query($sql);

$courses = [];

while ($row = $result->fetch_assoc()) {
    $courses[] = $row['course'];
}

// Return data as JSON
echo json_encode($courses);
?>
