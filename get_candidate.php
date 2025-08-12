<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo json_encode(["error" => "Unauthorized access"]);
    exit();
}

include 'db.php'; // Ensure your database connection is included

if (isset($_GET['id'])) {
    $id = intval($_GET['id']); // Sanitize input

    $sql = "SELECT * FROM candidates WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id); // Bind parameter
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $candidate = $result->fetch_assoc();

        // Ensure image_path exists in the database and is not empty
        if (!isset($candidate['image_path']) || empty($candidate['image_path'])) {
            $candidate['image_path'] = "uploads/default.jpg"; // Set default image
        }

        // Check if the file actually exists before using it
        if (!file_exists($candidate['image_path'])) {
            $candidate['image_path'] = "uploads/default.jpg"; // Use default if file is missing
        }

        echo json_encode($candidate); // Return candidate details as JSON
    } else {
        echo json_encode(["error" => "Candidate not found"]);
    }

    $stmt->close();
} else {
    echo json_encode(["error" => "No candidate ID provided"]);
}

$conn->close();
?>
