<?php
session_start();
include 'db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["csv_file"])) {
    $file = $_FILES["csv_file"]["tmp_name"];

    if ($_FILES["csv_file"]["size"] > 0) {
        $handle = fopen($file, "r");
        if (!$handle) {
            die("<script>alert('Error opening file.'); window.location.href='admin_candidates.php';</script>");
        }

        // Skip the first row (header)
        fgetcsv($handle);

        // Prepare SQL statement
        $stmt = $conn->prepare("INSERT IGNORE INTO voters (student_id, password, has_voted, given_name, middle_name, last_name, course, year_level, section, email) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if (!$stmt) {
            die("<script>alert('Database error: " . $conn->error . "'); window.location.href='admin_candidates.php';</script>");
        }

        // Ensure correct number of variables in bind_param
        $stmt->bind_param("ssisssssss", $student_id, $password, $has_voted, $given_name, $middle_name, $last_name, $course, $year_level, $section, $email);

        $rowCount = 0;
        $has_voted = 0; // Default: user has not voted
        $default_password = "chccY@2025";
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) < 8) {
                continue; // Skip malformed rows
            }

            list($student_id, $email, $given_name, $middle_name, $last_name, $course, $year_level, $section) = array_map('trim', $data);

            if (empty($student_id) || empty($email) || empty($given_name) || empty($last_name) || empty($course) || empty($year_level) || empty($section)) {
                continue; // Skip invalid rows
            }

            $password = $hashed_password;

            if ($stmt->execute()) {
                $rowCount++;
            }
        }

        fclose($handle);
        $stmt->close();
        $conn->close();

        echo "<script>alert('$rowCount voters successfully uploaded.'); window.location.href='admin_candidates.php';</script>";
        exit();
    } else {
        echo "<script>alert('No file uploaded or file is empty.'); window.location.href='admin_candidates.php';</script>";
        exit();
    }
} else {
    echo "<script>alert('Invalid request.'); window.location.href='admin_candidates.php';</script>";
    exit();
}
?>
