<?php
include 'db.php';

header('Content-Type: application/json');

$ssc_positions = [
    'President',
    'VP of External Affairs',
    'VP of Internal Affairs',
    'Secretary',
    'Treasurer',
    'Auditor',
    'Senator' // Added Senator here
];

$sql = "
    SELECT * 
    FROM candidates 
    WHERE position IN ('" . implode("','", $ssc_positions) . "') 
    AND student_organization = 'SSC'
    ORDER BY FIELD(position, 'President', 'VP of External Affairs', 'VP of Internal Affairs', 'Secretary', 'Treasurer', 'Auditor', 'Senator'), votes DESC
";

$result = $conn->query($sql);

$data = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $position = $row['position'];
        $data[$position][] = [
            'id' => $row['id'],
            'name' => "{$row['given_name']} {$row['middle_initial']}. {$row['last_name']}",
            'votes' => $row['votes'],
            'image' => $row['image_path'],
            'organization' => $row['student_organization'],
            'course' => $row['course'],
            'year' => $row['year'],
            'section' => $row['section']
        ];
    }
}

echo json_encode($data);
?>
