<?php
include 'db.php';

if (isset($_POST['organization'])) {
    $organization = $_POST['organization'];

    // Map organizations to their respective tables
    $positionTableMap = [
        'SSC' => 'positions',
        'SCP' => 'scp_positions',
        'SBAA' => 'sbaa_positions'
    ];

    // Validate organization to prevent SQL injection
    if (!array_key_exists($organization, $positionTableMap)) {
        echo json_encode([]);
        exit();
    }

    $positionTable = $positionTableMap[$organization];

    // Query to get position names and their candidate count
    $sql = "
        SELECT p.position, COUNT(c.id) AS total_candidates
        FROM $positionTable p
        LEFT JOIN candidates c 
        ON p.position = c.position 
        AND c.student_organization = ?
        GROUP BY p.position
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $organization);
    $stmt->execute();

    $result = $stmt->get_result();
    $positions = [];

    while ($row = $result->fetch_assoc()) {
        $positions[] = $row['position'] . " (" . $row['total_candidates'] . ")";
    }

    echo json_encode($positions); // Send data as JSON for AJAX
}
?>
