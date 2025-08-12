<?php
include 'db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']); // Sanitize input
    $query = $conn->query("SELECT platform FROM candidates WHERE id='$id'");
    $result = $query->fetch_assoc();

    if ($result) {
        echo json_encode(['platform' => $result['platform']]);
    } else {
        echo json_encode(['platform' => 'Platform information not available.']);
    }
} else {
    echo json_encode(['platform' => 'Invalid candidate ID.']);
}
?>
