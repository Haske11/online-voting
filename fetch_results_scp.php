<?php
include 'db.php';

header('Content-Type: application/json');

// Course group mapping
$courseGroups = [
    'ACT/BSCS' => ['ACT', 'BSCS'],
    'BEED/BSED' => ['BEED', 'BSEDENG', 'BSEDFIL', 'BSEDSS', 'BSEDMAT'],
    'BSCRIM/BSISM' => ['BSCRIM', 'BSISM'],
    'BSBAFM/BSA' => ['BSBAFM', 'BSA'],
    'BSN' => ['BSN'],
    'BSHM' => ['BSHM']
];

// Get course parameter from URL
$selectedCourse = isset($_GET['course']) ? $_GET['course'] : null;

// SCP position order for correct display
$scp_positions = [
    'Governor',
    'Vice Governor',
    'Secretary',
    'Treasurer',
    'Auditor',
    'Business Manager',
    'Public Relation Officer',
    'Sergeant at Arms Male',
    'Sergeant at Arms Female'
];

// SQL query to fetch SCP candidates
$sql = "
    SELECT * 
    FROM candidates 
    WHERE position IN ('" . implode("','", $scp_positions) . "') 
    AND student_organization = 'SCP'
";

// Handle course filtering for grouped courses
if ($selectedCourse) {
    if (isset($courseGroups[$selectedCourse])) {
        // Selected course is a group — filter for multiple courses
        $courseList = implode("','", $courseGroups[$selectedCourse]);
        $sql .= " AND course IN ('$courseList')";
    } else {
        // Selected course is an individual course
        $sql .= " AND course = '" . $conn->real_escape_string($selectedCourse) . "'";
    }
}

$sql .= " ORDER BY FIELD(position, '" . implode("','", $scp_positions) . "'), votes DESC";

$result = $conn->query($sql);

$data = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $position = $row['position'];
        $data[$position][] = [
            'id' => $row['id'],
            'name' => "{$row['given_name']} {$row['middle_initial']} {$row['last_name']}",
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

