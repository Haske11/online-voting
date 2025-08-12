<?php
session_start();
include 'db.php'; // Ensure this file contains the correct database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve form data
    $student_id = trim($_POST['student_id']);
    $email = trim($_POST['email']);
    $given_name = trim($_POST['given_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $course = trim($_POST['course']);
    $year_level = trim($_POST['year_level']);
    $section = trim($_POST['section']);

    // Generate default password (hashed)
    $default_password = "chccY@2025"; 
    $password = password_hash($default_password, PASSWORD_DEFAULT); // Hash the default password
    $has_voted = 0; // Default: user has not voted

    // Check if the student ID already exists
    $checkQuery = "SELECT * FROM voters WHERE student_id = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('Error: Student ID already exists!'); window.location.href='add_voter.php';</script>";
        exit();
    }

    // Insert voter into the database
    $insertQuery = "INSERT INTO voters (student_id, password, has_voted, given_name, middle_name, last_name, course, year_level, section, email) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param("ssisssssss", $student_id, $password, $has_voted, $given_name, $middle_name, $last_name, $course, $year_level, $section, $email);

    if ($stmt->execute()) {
        echo "<script>alert('Voter added successfully!'); window.location.href='view_voters.php';</script>";
    } else {
        echo "<script>alert('Error adding voter. Please try again.'); window.location.href='add_voter.php';</script>";
    }

    // Close statement and database connection
    $stmt->close();
    $conn->close();
} else {
    header("Location: add_voter.php");
    exit();
}
?>
