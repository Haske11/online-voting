<?php
// Include database connection
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $id = $_POST['id'];
    $given_name = $_POST['given_name'];
    $middle_initial = $_POST['middle_initial'];
    $last_name = $_POST['last_name'];
    $course = $_POST['course'];
    $year = $_POST['year'];
    $section = $_POST['section'];
    $position = $_POST['position'];
    $student_organization = $_POST['student_organization'];
    $party_list = $_POST['party_list'];
    $platform = $_POST['platform'];

    // Fetch the existing image path from the database
    $sql = "SELECT image_path FROM candidates WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $candidate = $result->fetch_assoc();

    if (!$candidate) {
        echo "Error: Candidate not found.";
        exit();
    }

    $existing_image_path = $candidate['image_path'] ?? '';

    // File upload handling
    $target_dir = "uploads/";
    $uploadOk = 1;
    $image_path = $existing_image_path;

    if (!empty($_FILES["image_path"]["name"])) {
        $image_name = basename($_FILES["image_path"]["name"]);
        $imageFileType = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));

        $new_image_name = uniqid("candidate_", true) . "." . $imageFileType;
        $target_file = $target_dir . $new_image_name;

        $check = getimagesize($_FILES["image_path"]["tmp_name"]);
        if ($check === false) {
            echo "File is not an image.";
            $uploadOk = 0;
        }

        if (!in_array($imageFileType, ["jpg", "jpeg", "png", "gif"])) {
            echo "Only JPG, JPEG, PNG & GIF files are allowed.";
            $uploadOk = 0;
        }

        if ($uploadOk == 1) {
            if (move_uploaded_file($_FILES["image_path"]["tmp_name"], $target_file)) {
                $image_path = $target_file;
            } else {
                echo "Error uploading image.";
                exit;
            }
        }
    }

    // Validate input
    if (empty($id) || empty($given_name) || empty($last_name) || empty($course) || empty($year) || empty($section) || empty($position) || empty($student_organization) || empty($party_list) || empty($platform)) {
        echo "All fields are required!";
        exit;
    }

    // Update query
    $sql = "UPDATE candidates SET 
                given_name = ?, 
                middle_initial = ?, 
                last_name = ?, 
                course = ?, 
                year = ?, 
                section = ?, 
                position = ?,
                student_organization = ?,
                party_list = ?, 
                platform = ?,
                image_path = ? 
            WHERE id = ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param(
        "sssssssssssi", 
        $given_name, 
        $middle_initial, 
        $last_name, 
        $course, 
        $year, 
        $section, 
        $position, 
        $student_organization, 
        $party_list, 
        $platform, 
        $image_path, 
        $id
    );
}

    // Execute the query
    if ($stmt->execute()) {
        echo "<script>
                alert('Candidate updated successfully!');
                window.location.href = 'index.php';
              </script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request!";
}
?>
