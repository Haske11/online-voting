<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php'; // Ensure this includes your database connection

// Fetch all voters from the database
$sql = "SELECT student_id, given_name, middle_name, last_name, course, year_level, section, email, has_voted FROM voters ORDER BY student_id ASC";
$result = $conn->query($sql);

// Get current page filename for sidebar highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Voters | e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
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
    <div class="header">
        <h2>View Voters</h2>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <br>

        <div class="table-container">
            <table id="votersTable" class="table table-bordered">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Given Name</th>
                        <th>Middle Name</th>
                        <th>Last Name</th>
                        <th>Course</th>
                        <th>Year Level</th>
                        <th>Section</th>
                        <th>Email</th>
                        <th>Has Voted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['student_id']); ?></td>
                            <td><?= htmlspecialchars($row['given_name']); ?></td>
                            <td><?= htmlspecialchars($row['middle_name']); ?></td>
                            <td><?= htmlspecialchars($row['last_name']); ?></td>
                            <td><?= htmlspecialchars($row['course']); ?></td>
                            <td><?= htmlspecialchars($row['year_level']); ?></td>
                            <td><?= htmlspecialchars($row['section']); ?></td>
                            <td><?= htmlspecialchars($row['email']); ?></td>
                            <td><?= $row['has_voted'] ? '✔️' : '❌'; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bootstrap & DataTables Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>

    <script>
        $(document).ready(function () {
            let table = $('#votersTable').DataTable({
                "paging": true,
                "ordering": true,
                "info": true
            });

            // Custom search box
            $('#search').on('keyup', function () {
                table.search(this.value).draw();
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


            let currentPage = "<?= $currentPage; ?>";

            // Open submenu if on "Manage Voters" pages
            if (currentPage === "view_voters.php" || currentPage === "add_voter.php") {
                $(".sidebar ul li a:contains('Manage Voters')").next("ul").show();
            }


        });
    </script>
</body>
</html>
