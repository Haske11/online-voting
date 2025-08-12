<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php';

$message = "";

// Ensure uploads directory exists
$upload_dir = "uploads/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $given_name = $_POST['given_name'];
    $middle_initial = $_POST['middle_initial'];
    $last_name = $_POST['last_name'];
    $course = $_POST['course'];
    $year = $_POST['year'];
    $section = $_POST['section'];
    $position = $_POST['position'];
    $student_organization = $_POST['student_organization'];
    $platform = $_POST['platform']; 
    $party_list = $_POST['party_list'];  // New field
    
    $image_path = "uploads/"; // Default empty path

    // Handle image upload
    if (!empty($_FILES["candidate_image"]["name"])) {
        $image_name = basename($_FILES["candidate_image"]["name"]);
        $target_file = $upload_dir . time() . "_" . $image_name; // Unique filename
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validate image file
        $check = getimagesize($_FILES["candidate_image"]["tmp_name"]);
        if ($check === false) {
            $message = "File is not an image.";
        } elseif ($_FILES["candidate_image"]["size"] > 10000000) { // Limit size to 10MB
            $message = "Image file is too large.";
        } elseif (!in_array($imageFileType, ["jpg", "png", "jpeg", "gif"])) {
            $message = "Only JPG, JPEG, PNG, and GIF files are allowed.";
        } else {
            if (move_uploaded_file($_FILES["candidate_image"]["tmp_name"], $target_file)) {
                $image_path = $target_file; // Store image path
            } else {
                $message = "Error uploading image.";
            }
        }
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO candidates 
    (given_name, middle_initial, last_name, course, year, section, position, student_organization, platform, party_list, image_path) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssss", $given_name, $middle_initial, $last_name, $course, $year, $section, $position, $student_organization, $platform, $party_list, $image_path);

    if ($stmt->execute()) {
        $message = "Candidate added successfully!";
    } else {
        $message = "Error adding candidate.";
    }

    $stmt->close();
}

// Get current page filename
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Candidate | e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            display: flex;
            height: 100vh;
            background: #f4f4f4;
        }

        .sidebar {
            width: 250px;
            background: #1e3c72;
            color: white;
            padding-top: 20px;
            position: fixed;
            height: 100%;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
        }

        .sidebar ul li {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar ul li a {
            color: white;
            text-decoration: none;
            font-size: 16px;
            display: flex;
            align-items: center;
        }

        .sidebar ul li a i {
            margin-right: 10px;
        }

        .sidebar ul li:hover, .sidebar ul li.active {
            background: #2a5298;
            font-weight: bold;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            flex-grow: 1;
            width: calc(100% - 250px);
        }

        .header {
            background: white;
            padding: 15px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h2 {
            color: #333;
        }

        .logout-btn {
            background: #ff4d4d;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: #d63434;
        }

        .form-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
            width: 400px;
            margin-top: 20px;
        }

        .form-container h3 {
            margin-bottom: 15px;
            color: #333;
        }

        .form-container input, .form-container select, .form-container button {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .form-container button {
            background: #1e3c72;
            color: white;
            border: none;
            cursor: pointer;
        }

        .form-container button:hover {
            background: #2a5298;
        }

        .message {
            margin-top: 10px;
            color: green;
        }

        .form-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            margin-top: 10px;
        }

        .form-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .form-group {
            flex: 1;
        }

        .form-container input {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .required::after {
            content: " *";
            color: red;
            font-weight: bold;
        }

        .platform-container {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .styled-textarea {
            width: 100%; 
            height: 150px;
            padding: 15px;
            border: 2px solid #2a5298;  /* Green border for fresh look */
            border-radius: 10px;
            background-color: #f9f9f9;  /* Light background for comfort */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            resize: none;  /* Disable resizing */
            font-size: 16px;
            line-height: 1.5;
            transition: border 0.3s, background 0.3s;
        }

        .styled-textarea:focus {
            outline: none;
            border-color: #2a5298;
            background-color: #ffffff;  /* Bright background for focus */
            box-shadow: 0 0 10px rgba(76, 175, 80, 0.3);  /* Focus glow */
        }

        .styled-textarea::placeholder {
            color: #aaa;  /* Softer placeholder text */
            font-style: italic;
        }

    </style>
</head>
<body>

     <!-- Sidebar -->
    <div class="sidebar">
        <h2><i class="fas fa-user-shield"></i> Admin Panel</h2>
        <ul>
            <li class="<?= ($currentPage == 'admin_dashboard.php') ? 'active' : ''; ?>">
                <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>

            <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'official'): ?>
                <li class="<?= ($currentPage == 'add_candidate.php') ? 'active' : ''; ?>">
                    <a href="add_candidate.php"><i class="fas fa-user-plus"></i> Add Candidate</a>
                </li>
            <?php endif; ?>
            
            <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'official'): ?>
            <li class="<?= ($currentPage == 'admin_candidates.php') ? 'active' : ''; ?>">
                <a href="admin_candidates.php"><i class="fas fa-users"></i> Manage Candidates</a>
            </li>
            <?php endif; ?>

            <li>
                <a href="#"><i class="fas fa-users"></i> Manage Voters</a>
                <ul class="submenu">
                    <li><a href="view_voters.php">View Voters</a></li>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li><a href="add_voter.php">Add Voter</a></li>
                    <?php endif; ?>
                </ul>
            </li>

            <li>
                <a href="#"><i class="fas fa-chart-bar"></i> View Results</a>
                <ul class="submenu">
                    <li>
                        <a href="#">Result</a>
                        <ul class="submenu">
                            <li><a href="result.php">SSC Results</a></li>
                            <li><a href="scp.php">SCP Results</a></li>
                        </ul>
                    </li>

                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li>
                        <a href="#">Voters' Votes</a>
                        <ul class="submenu">
                            <li><a href="voters_vote.php">SSC Voters' Votes</a></li>
                            <li><a href="scp_votes.php">SCP Voters' Votes</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                </ul>
            </li>

            <?php if ($_SESSION['role'] === 'admin'): ?>
                <li class="<?= ($currentPage == 'settings.php') ? 'active' : ''; ?>">
                    <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                </li>
            <?php endif; ?>

            <li>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- <div class="header">
            <h2>Add Candidate</h2>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div> -->

        <div class="form-container">
            <h3>Enter Candidate Details</h3>
            <?php if (!empty($message)) { echo "<p class='message'>$message</p>"; } ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-row" style="margin-bottom: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label class="required">Given Name</label>
                        <input type="text" name="given_name" placeholder="Given Name" required>
                    </div>

                    <div class="form-group" style="flex: 0.5;">
                        <label>Middle Initial</label>
                        <input type="text" name="middle_initial" placeholder="Middle Initial">
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label class="required">Last Name</label>
                        <input type="text" name="last_name" placeholder="Last Name" required>
                    </div>
                </div>


                <div class="form-row" style="margin-bottom: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label class="required">Course</label>
                        <select name="course" id="course" required>
                            <option value="" disabled selected>Select Course</option>
                        </select>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label class="required">Year</label>
                        <input type="number" name="year" placeholder="Year (e.g., 1, 2, 3, 4)" required>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label class="required">Section</label> 
                        <input type="text" name="section" placeholder="Section" required>
                    </div>
                </div>
              
                <div class="form-row" style="margin-bottom: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label class="required">Student Organization</label>
                        <select name="student_organization" id="student_organization" onchange="updatePositions()" required>
                            <option value="" disabled selected>Select Student Organization</option>
                            <option value="SSC">SSC Supreme Student Council</option>
                            <option value="SCP">SCP Student Council Positions</option>
                        </select>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label class="required">Position</label>
                        <select name="position" id="position" required>
                            <option value="" disabled selected>Select Position</option>
                        </select>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label>Party List</label>
                        <input type="text" name="party_list" placeholder="Party List">
                    </div>
                </div>
                <div class="form-row">
                    

                    
                    
                    <div class="form-group">
                        <label class="required">Candidate Image</label>
                        <input type="file" name="candidate_image" id="candidate_image" accept="image/*" required onchange="previewImage(event)">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group platform-container">
                        <label >Candidate Platform</label>
                        <textarea name="platform" placeholder="Write your platform here..." class="styled-textarea"></textarea>
                    </div>
                    <!-- <div class="form-group">
                        <input type="file" name="candidate_image" id="candidate_image" accept="image/*" required onchange="previewImage(event)">
                    </div> -->
                </div>
                <div style="text-align: center; margin-top: 10px;">
                    <img id="imagePreview" src="#" alt="Image Preview" style="display: none; width: 150px; height: 150px; border-radius: 10px; object-fit: cover; border: 1px solid #ccc;">
                </div>

                <script>
                    function updatePositions() {
                    const organization = document.getElementById("student_organization").value;
                    const positionSelect = document.getElementById("position");

                    // Clear previous options
                    positionSelect.innerHTML = '<option value="" disabled selected>Select Position</option>';

                    // AJAX request to fetch positions from the database
                    const xhr = new XMLHttpRequest();
                    xhr.open("POST", "fetch_positions.php", true);
                    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

                    xhr.onload = function () {
                        if (xhr.status === 200) {
                            const positions = JSON.parse(xhr.responseText);

                            positions.forEach(position => {
                                const [positionName, count] = position.split(" ("); // Split name and count
                                const option = document.createElement("option");
                                option.value = positionName.trim(); // Extract position name only for insertion

                                // Use HTML in the dropdown with styled count
                                option.innerHTML = `${positionName.trim()} <span style="color: gray;">(${count}`; // Count in gray
                                positionSelect.appendChild(option);
                            });
                        }
                    };

                    xhr.send("organization=" + encodeURIComponent(organization));
                }

                </script>

                <script>
                    document.addEventListener("DOMContentLoaded", function () {
                        const courseSelect = document.getElementById("course");

                        // AJAX request to fetch courses
                        const xhr = new XMLHttpRequest();
                        xhr.open("GET", "fetch_courses.php", true);

                        xhr.onload = function () {
                            if (xhr.status === 200) {
                                const courses = JSON.parse(xhr.responseText);

                                // Populate the dropdown
                                courses.forEach(course => {
                                    const option = document.createElement("option");
                                    option.value = course;
                                    option.textContent = course;
                                    courseSelect.appendChild(option);
                                });
                            }
                        };

                        xhr.send();
                    });
                </script>


                <script>
                function previewImage(event) {
                    const reader = new FileReader();
                    reader.onload = function(){
                        const output = document.getElementById('imagePreview');
                        output.src = reader.result;
                        output.style.display = 'block';
                    };
                    reader.readAsDataURL(event.target.files[0]);
                }
                </script>

                <button type="submit">Add Candidate</button>
            </form>
        </div>

    </div>

    <!-- Bootstrap JS, jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>



    <script>
        $(document).ready(function () {
        $('.edit-btn').click(function () {
            let id = $(this).data('id');

            $.ajax({
                url: 'get_candidate.php',
                type: 'GET',
                data: { id: id },
                success: function (response) {
                    let candidate = JSON.parse(response);
                    $('#candidate_id').val(candidate.id);
                    $('#given_name').val(candidate.given_name);
                    $('#middle_initial').val(candidate.middle_initial);
                    $('#last_name').val(candidate.last_name);
                    $('#course').val(candidate.course);
                    $('#year').val(candidate.year);
                    $('#student_organization').val(candidate.student_organization);
                    $('#section').val(candidate.section);
                    $('#position').val(candidate.position);
                    $('#platform').val(candidate.platform);
                    $('#party_list').val(candidate.party_list);  // Added

                    // Set image preview
                    $("#candidatePreview").attr("src", candidate.image_path || "uploads/default.jpg");
                }
            });
        });

        // Handle form submission with image
        $('#editForm').submit(function (e) {
            e.preventDefault();

            let formData = new FormData(this);

            formData.append("student_organization", $('#student_organization').val());

            $.ajax({
                url: 'update_candidate.php',
                type: 'POST',
                data: formData,
                contentType: false, // Required for file upload
                processData: false, // Prevent jQuery from converting it to a string
                success: function (response) {
                    alert(response);
                    location.reload();
                }
            });
        });

        // Preview image before upload
        $("#image_path").change(function () {
            let reader = new FileReader();
            reader.onload = function (e) {
                $("#candidatePreview").attr("src", e.target.result);
            };
            reader.readAsDataURL(this.files[0]);
        });

        $(".delete-btn").click(function (e) {
        e.preventDefault(); // Prevent default link behavior

        let candidateRow = $(this).closest("tr");
        let candidateId = $(this).attr("href").split("=")[1]; // Extract ID from URL

        if (confirm("Are you sure you want to delete this candidate?")) {
            $.ajax({
                url: "delete_candidate.php",
                type: "POST",
                data: { id: candidateId },
                dataType: "json",
                success: function (response) {
                    if (response.status === "success") {
                        candidateRow.fadeOut(500, function () {
                            $(this).remove();
                        });
                    } else {
                        alert(response.message);
                    }
                },
                error: function () {
                    alert("Error deleting candidate.");
                }
            });
        }
    });

        $(document).ready(function () {
            let $tableBody = $("#candidateTable tbody");
            let originalRows = $tableBody.find("tr").clone(); // Clone rows for reference

            $("#searchInput").on("keyup", function () {
                let value = $(this).val().toLowerCase();

                if (value === "") {
                    $tableBody.empty().append(originalRows.clone()); // Restore when empty
                    return;
                }

                let filteredRows = originalRows.filter(function () {
                    return $(this).text().toLowerCase().includes(value);
                });

                // Sort filtered rows by name (column index 1)
                filteredRows.sort(function (a, b) {
                    let nameA = $(a).find("td:eq(1)").text().toLowerCase();
                    let nameB = $(b).find("td:eq(1)").text().toLowerCase();
                    return nameA.localeCompare(nameB);
                });

                // Replace table body with sorted results
                $tableBody.empty().append(filteredRows);
            });
        });

        // Hide all submenus by default
    $(".sidebar ul ul").hide();

    $(".sidebar ul li a").click(function (e) {
        let submenu = $(this).next("ul");

        if (submenu.length) {
            e.preventDefault(); // Prevent default only for links with a submenu
            submenu.slideToggle();
        }
    });

    // Hide all submenus when the mouse leaves the sidebar
    $(".sidebar").mouseleave(function () {
        $(".sidebar ul ul").slideUp(); // Slide up all submenus
    });

    });

    </script>

</body>
</html>
