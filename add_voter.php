<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php'; // Ensure this includes your database connection

// Fetch all candidates from the database
$sql = "SELECT id, given_name, middle_initial, last_name, course, year, section, position, image_path FROM candidates ORDER BY position";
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

        .button-group {
            display: flex;
            gap: 10px; /* Space between buttons */
        }

        .bulk-upload-btn, .logout-btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
            text-align: center;
            flex-grow: 1; /* Make buttons similar in width */
        }

        .bulk-upload-btn {
            background: #28a745; /* Green */
            color: white;
        }

        .bulk-upload-btn:hover {
            background: #218838; /* Darker green */
        }

        .logout-btn {
            background: #ff4d4d; /* Red */
            color: white;
        }

        .logout-btn:hover {
            background: #d63434; /* Darker red */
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

    <div class="main-content">
    <div class="header">
        <h2>Add Voter</h2>
         <!-- Add this inside the sidebar under "Manage Voters" -->

         <div class="button-group">
            <a href="#" class="bulk-upload-btn" data-toggle="modal" data-target="#bulkUploadModal">
                <i class="fas fa-upload"></i> Bulk Upload
            </a>

            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="container mt-4">
        <div class="card p-4">
            <h4 class="mb-3">Voter Registration</h4>
            <form action="process_add_voter.php" method="POST">
                <div class="row">
                    <!-- Left Column -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="student_id">Student ID</label>
                            <input type="text" class="form-control" id="student_id" name="student_id" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="given_name">Given Name</label>
                            <input type="text" class="form-control" id="given_name" name="given_name" required>
                        </div>
                        <div class="form-group">
                            <label for="middle_name">Middle Name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name">
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                        <div class="form-group">
                            <label for="course">Course</label>
                            <input type="text" class="form-control" id="course" name="course" required>
                        </div>
                        <div class="form-group">
                            <label for="year_level">Year Level</label>
                            <input type="text" class="form-control" id="year_level" name="year_level" required>
                        </div>
                        <div class="form-group">
                            <label for="section">Section</label>
                            <input type="text" class="form-control" id="section" name="section" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-3">Add Voter</button>
            </form>
        </div>
    </div>
</div>


 <!-- Modal for Bulk Upload -->
 <div class="modal fade" id="bulkUploadModal" tabindex="-1" role="dialog" aria-labelledby="bulkUploadModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkUploadModalLabel">Bulk Upload Voters</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Download the <a href="sample_voters_template.csv" download>CSV Template</a> before uploading.</p>
                    <form action="process_bulk_upload.php" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="csv_file">Upload CSV File</label>
                            <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Upload</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    

    <!-- Bootstrap JS, jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>



    <script>
        $(document).ready(function () {
        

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


        let currentPage = "<?= $currentPage; ?>";

        // Open submenu if on "Manage Voters" pages
        if (currentPage === "view_voters.php" || currentPage === "add_voter.php") {
            $(".sidebar ul li a:contains('Manage Voters')").next("ul").show();
        }

    });

    </script>
</body>
</html>
