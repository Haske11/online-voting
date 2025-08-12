<?php
include 'db.php';

$query = $conn->query("SELECT * FROM candidates ORDER BY votes DESC");

while ($row = $query->fetch_assoc()) {
    echo $row['name'] . " - " . $row['position'] . " - Votes: " . $row['votes'] . "<br>";
}
?>
