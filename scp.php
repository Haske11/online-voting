<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php'; // Ensure this includes your database connection

// Fetch all candidates from the database
$sql = "SELECT id, given_name, middle_initial, last_name, course, year, section, position, image_path, student_organization 
        FROM candidates 
        ORDER BY position";

$result = $conn->query($sql);

// Get current page filename for sidebar highlighting
$currentPage = basename($_SERVER['PHP_SELF']);

// Define course groups
$courseGroups = [
    'ACT/BSCS' => ['ACT', 'BSCS'],
    'BEED/BSED' => ['BEED', 'BSEDENG', 'BSEDFIL', 'BSEDSS', 'BSEDMAT'],
    'BSCRIM/BSISM' => ['BSCRIM', 'BSISM'],
    'BSBAFM/BSA' => ['BSBAFM', 'BSA'],
    'BSN' => ['BSN'],
    'BSHM' => ['BSHM']
];

// Create course group buttons
$courses = array_keys($courseGroups);

// Check for selected course filter
$selectedCourse = isset($_GET['course']) ? $_GET['course'] : '';

// Modify query to filter by grouped courses
$sql = "SELECT id, given_name, middle_initial, last_name, course, year, section, position, image_path, student_organization 
        FROM candidates 
        WHERE student_organization = 'SCP'";

if (!empty($selectedCourse) && isset($courseGroups[$selectedCourse])) {
    $filteredCourses = implode("','", $courseGroups[$selectedCourse]);
    $sql .= " AND course IN ('$filteredCourses')";
}

$sql .= " ORDER BY position";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates | e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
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

        .candidates-container {
            margin-top: 20px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 10px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #1e3c72;
            color: white;
        }

        td img {
            width: 100px; /* Adjust width as needed */
            height: auto; /* Maintain aspect ratio */
            border-radius: 0; /* Remove rounded corners */
            object-fit: contain; /* Ensure full image is visible */
            border: none; /* Remove border */
        }

        .edit-btn, .delete-btn {
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            transition: 0.3s;
            margin-right: 5px;
        }

        .edit-btn {
            background: #4CAF50;
            color: white;
        }

        .delete-btn {
            background: #ff4d4d;
            color: white;
        }

        .edit-btn:hover {
            background: #45a049;
        }

        .delete-btn:hover {
            background: #d63434;
        }

        /* Ensure modal is properly centered */
        .modal-content {
            border-radius: 10px;
        }

        .course-btn {
            background: #1e3c72;
            color: #fff;
            border: 2px solid #1e3c72;
            padding: 15px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            min-width: 120px; /* Ensures a reasonable starting width */
            width: auto;      /* Adjusts dynamically to content */
            max-width: 100%;  /* Prevents overflow */
            white-space: nowrap; /* Ensures text stays on one line */
            overflow: hidden;    /* Prevents text overflow */
            text-overflow: ellipsis; /* Adds '...' if text is too long */
            transition: background 0.3s, transform 0.2s;
        }

        .course-buttons {
            display: flex;
            flex-wrap: wrap;  /* Ensures buttons wrap on smaller screens */
            gap: 10px;        /* Adds spacing between buttons */
        }

        .course-btn:hover {
            background: #2a5298;
            color: #FDDA0D;
            transform: scale(1.05);
        }

        .course-btn.active {
            background: #4CAF50;
            border-color: #4CAF50;
            font-weight: bold;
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
            
            <?php if ($_SESSION['role'] === 'admin'): ?>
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
        <div class="filter-container">
            <h4>Filter SCP Candidates by Course</h4>
            <div class="course-buttons">
                <a href="result_scp.php" 
                class="course-btn <?= empty($selectedCourse) ? 'active' : '' ?>">
                All Courses
                </a>

                <?php foreach ($courses as $course): ?>
                    <a href="result_scp.php?course=<?= urlencode($course) ?>"
                    class="course-btn <?= ($selectedCourse == $course) ? 'active' : '' ?>">
                        <?= htmlspecialchars($course) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

     <script>
        $(document).ready(function () {
            $("#courseFilter").on("change", function () {
                let selectedCourse = $(this).val();
                window.location.href = `result_scp.php?course=${selectedCourse}`;
            });
        });
     </script>
    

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
