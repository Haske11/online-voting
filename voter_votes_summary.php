<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['student'])) {
    echo json_encode(['success' => false, 'message' => '❌ Error: Voter ID is missing.']);
    exit();
}

$student_id = $_SESSION['student']; // Get voter ID

$sql = "
    SELECT v.position, c.given_name, c.middle_initial, c.last_name, 
           c.image_path, c.course, c.year, c.section
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.id
    WHERE v.voter_id = ?
    ORDER BY FIELD(v.position, 'President', 'VP of External Affairs', 'VP of Internal Affairs', 
                   'Secretary', 'Treasurer', 'Auditor', 'Senator')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $position = $row['position'];
        $data[$position][] = [
            'name' => "{$row['given_name']} {$row['middle_initial']} {$row['last_name']}",
            'image' => $row['image_path'],
            'course' => $row['course'],
            'year' => $row['year'],
            'section' => $row['section']
        ];
    }
}

echo json_encode($data);
?>
