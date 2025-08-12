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

        #editModal .modal-dialog {
            max-width: 800px; /* Adjust width as needed */
        }

    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <h2 style="display: block;
    font-size: 1.5em;
    margin-block-end: 0.83em;
    margin-inline-start: 0px;
    margin-inline-end: 0px;
    font-weight: bold;
    unicode-bidi: isolate;"><i class="fas fa-user-shield"></i> Admin Panel</h2>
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
        <div class="header">
            <h2>Manage Candidates</h2>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search candidates...">

        <div class="candidates-container">
            <h2>List of Candidates</h2>
            <table id="candidateTable">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Year</th>
                        <th>Section</th>
                        <th>Student Organization</th>
                        <th>Position</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="candidateTable">
                    <?php 
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td><img src='" . $row['image_path'] . "'></td>";
                            echo "<td>" . $row['given_name'] . " " . $row['middle_initial'] . ". " . $row['last_name'] . "</td>";
                            echo "<td>" . $row['course'] . "</td>";
                            echo "<td>" . $row['year'] . "</td>";
                            echo "<td>" . $row['section'] . "</td>";
                            echo "<td>" . $row['student_organization'] . "</td>";
                            echo "<td>" . $row['position'] . "</td>";
                            echo "<td>
        <button class='edit-btn btn btn-primary' data-toggle='modal' data-target='#editModal' 
                data-id='" . $row['id'] . "' data-given_name='" . $row['given_name'] . "'
                data-middle_initial='" . $row['middle_initial'] . "' data-last_name='" . $row['last_name'] . "'
                data-course='" . $row['course'] . "' data-year='" . $row['year'] . "' 
                data-section='" . $row['section'] . "' data-position='" . $row['position'] . "'>
            <i class='fas fa-edit'></i> Edit
        </button>

        <a href='delete_candidate.php?id=" . $row['id'] . "' class='delete-btn btn btn-danger'\");'>
            <i class='fas fa-trash-alt'></i> Delete
        </a>
      </td>";

echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7'>No candidates found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bootstrap Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Candidate</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                
                <div class="modal-body">
                    <form id="editForm" enctype="multipart/form-data">
                        <input type="hidden" id="candidate_id" name="id">

                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="given_name">Given Name</label>
                                <input type="text" class="form-control" id="given_name" name="given_name">
                            </div>

                            <div class="form-group col-md-4">
                                <label for="middle_initial">Middle Initial</label>
                                <input type="text" class="form-control" id="middle_initial" name="middle_initial">
                            </div>

                            <div class="form-group col-md-4">
                                <label for="last_name">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name">
                            </div>
                        </div>

                        <div class="form-row">
                            <!-- <div class="form-group col-md-6">
                                <label for="last_name">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name">
                            </div> -->
                            <div class="form-group col-md-4">
                                <label for="course">Course</label>
                                <input type="text" class="form-control" id="course" name="course">
                            </div>

                            <div class="form-group col-md-4">
                                <label for="year">Year</label>
                                <input type="text" class="form-control" id="year" name="year">
                            </div>

                            <div class="form-group col-md-4">
                                <label for="section">Section</label>
                                <input type="text" class="form-control" id="section" name="section">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="student_organization">Student Organization</label>
                                <input type="text" class="form-control" id="student_organization" name="student_organization">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="position">Position</label>
                                <input type="text" class="form-control" id="position" name="position">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="party_list">Party List</label>
                                <input type="text" class="form-control" id="party_list" name="party_list">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="platform">Platform</label>
                            <textarea class="form-control" id="platform" name="platform" rows="3"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="image_path">Candidate Image</label>
                            <input type="file" class="form-control-file" id="image_path" name="image_path" accept="image/*">
                            <img id="candidatePreview" src="uploads/default.jpg" alt="Candidate Image" style="width:100px; margin-top:10px;">
                        </div>
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" form="editForm" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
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

                    $('#party_list').val(candidate.party_list);
                    $('#platform').val(candidate.platform);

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
