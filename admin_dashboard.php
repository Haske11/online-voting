<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

$role = $_SESSION['role'] ?? 'Unknown';

include 'db.php'; // Database connection file

// Dummy Data (Replace with Database Queries)
// $total_candidates = 5; // Example count from database
// $total_voters = 150; // Example count from database
// $total_votes_cast = 120; // Example count from database

// Get current page filename
$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch total candidates
$result = $conn->query("SELECT COUNT(*) AS total_candidates FROM candidates");
$row = $result->fetch_assoc();
$total_candidates = $row['total_candidates'];

// Fetch total voters
$result = $conn->query("SELECT COUNT(*) AS total_voters FROM voters");
$row = $result->fetch_assoc();
$total_voters = $row['total_voters'];

// Fetch total votes cast
$result = $conn->query("SELECT COUNT(*) AS total_votes_cast FROM votes");
$row = $result->fetch_assoc();
$total_votes_cast = $row['total_votes_cast'];

// Fetch total voters has voted
$result = $conn->query("SELECT COUNT(*) AS total_voted FROM voters WHERE has_voted = 1");
$row = $result->fetch_assoc();
$total_voted = $row['total_voted'];


// Fetch total voters per course
$course_counts = [];
$result = $conn->query("SELECT course, COUNT(*) AS total FROM voters GROUP BY course");

while ($row = $result->fetch_assoc()) {
    $course_counts[$row['course']] = $row['total'];
}

// Calculate voting percentage
$percentage = ($total_voted > 0) 
    ? round(($total_votes_cast / $total_voters) * 100) 
    : 0;

// Calculate voting percentage as a float with 1 decimal place
$percentage_float = ($total_voters > 0) 
    ? round(($total_voted / $total_voters) * 100, 4) 
    : 0;

$percentage_int = ($total_voters > 0) 
    ? intval(($total_voted / $total_voters) * 100) 
    : 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | e-Voting System</title>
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

        /* Sidebar */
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

        .sidebar ul li.active a {
            padding-left: 10px;
        }

        /* Main Content */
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

        /* Dashboard Cards */
        .dashboard-cards {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            flex: 1;
            min-width: 200px;
        }

        .card i {
            font-size: 30px;
            margin-bottom: 10px;
            color: #1e3c72;
        }

        .card h3 {
            font-size: 18px;
            margin-bottom: 5px;
            color: #333;
        }

        .card p {
            font-size: 14px;
            color: #666;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            .main-content {
                margin-left: 200px;
                width: calc(100% - 200px);
            }
        }

        @media (max-width: 576px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                text-align: center;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            .dashboard-cards {
                flex-direction: column;
            }
        }

        .progress-container {
            background-color: #e0e0e0;
            border-radius: 20px;
            height: 20px;
            width: 100%;
            overflow: hidden;
            margin-top: 10px;
            position: relative;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #1e3c72);
            text-align: center;
            color: #fff;
            font-weight: bold;
            line-height: 20px;
            border-radius: 20px;
            width: 0;
            transition: width 1.5s ease-in-out;
        }

        #progressText {
            position: absolute;
            width: 100%;
            text-align: center;
            font-weight: bold;
            color: #333;
            z-index: 2;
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
            <h2>Welcome!</h2>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <!-- Dashboard Overview -->
        <h3 style="margin-top: 20px; color: #333;">Dashboard Summary</h3>
        <div class="dashboard-cards">
            <div class="card">
                <i class="fas fa-user-plus"></i>
                <h3>Total Candidates</h3>
                <p id="totalCandidates">0</p>
            </div>

            <div class="card">
                <i class="fas fa-users"></i>
                <h3>Total Voters</h3>
                <p>
                    <a href="admin_dashboard.php?view=voters_by_course" 
                    style="text-decoration: none; color: #1e3c72; font-weight: bold;" 
                    id="totalVoters">0</a> <!-- Added ID for animation -->
                </p>
            </div>

            <div class="card">
                <i class="fas fa-check-circle"></i>
                <h3>Total Votes Cast</h3>
                <p id="totalVotesCast">0</p>
            </div>

            <?php
                if (isset($_GET['view']) && $_GET['view'] === 'voters_by_course'): ?>
                    <div class="dashboard-content"> <!-- Keep only this section visible -->
                        <div class="dashboard-cards">
                            <?php
                            // Fetch total voters and total votes cast per course
                            $course_counts = [];
                            $result = $conn->query("
                                SELECT 
                                    course, 
                                    COUNT(*) AS total_voters, 
                                    SUM(has_voted = 1) AS total_voted
                                FROM voters
                                GROUP BY course
                            ");

                            while ($row = $result->fetch_assoc()) {
                                $course_counts[$row['course']] = [
                                    'total_voters' => $row['total_voters'],
                                    'total_voted' => $row['total_voted']
                                ];
                            }

                            foreach ($course_counts as $course => $data): ?>
                                <div class="card">
                                    <i class="fa-regular fa-user"></i>
                                    <h3><?php echo htmlspecialchars($course); ?></h3>
                                    <p>
                                        <?php echo $data['total_voted']; ?> / 
                                        <?php echo $data['total_voters']; ?> Voters
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <a href="admin_dashboard.php" 
                        class="back-btn" 
                        style="display: inline-block; background: #007bff; color: #fff; padding: 8px 15px; border-radius: 5px; text-decoration: none; margin-top: 20px;">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>

                <?php else: ?>
                    <!-- Main Dashboard Content -->
                    <div class="dashboard-main-content">
                        <!-- Your other dashboard content here -->
                    </div>
                <?php endif; ?>


            <!-- Progress Bar -->
            <div class="progress-container">
                <div class="progress-bar" id="progressBar">
                    <?php echo $percentage_int; ?>%
                </div>
            </div>
            <p style="text-align: center; margin-top: 5px; color: #333;">
                Voting Percentage: <?php echo $percentage_float; ?>% of total voters have cast their vote.
            </p>

        
        </div>
    </div>

    <script>
        window.onload = function() {
            // === Progress Bar Animation ===
            const progressBar = document.getElementById('progressBar');
            const progressText = document.getElementById('progressText');
            const targetPercentage = <?php echo $percentage_float; ?>; // PHP percentage value

            let currentPercentage = 0;
            const progressInterval = setInterval(() => {
                if (currentPercentage >= targetPercentage) {
                    clearInterval(progressInterval);
                } else {
                    currentPercentage++;
                    progressBar.style.width = currentPercentage + '%';
                    progressText.innerText = currentPercentage + '%';
                }
            }, 20);

            // === Number Animation ===
            function animateNumber(elementId, targetValue, duration) {
                const element = document.getElementById(elementId);
                let startValue = 0;
                const increment = Math.ceil(targetValue / (duration / 20));

                const numberInterval = setInterval(() => {
                    startValue += increment;
                    if (startValue >= targetValue) {
                        element.innerText = targetValue; // Ensure exact final value
                        clearInterval(numberInterval);
                    } else {
                        element.innerText = startValue;
                    }
                }, 20);
            }

            animateNumber('totalCandidates', <?php echo $total_candidates; ?>, 2000); 
            animateNumber('totalVoters', <?php echo $total_voters; ?>, 2000);        
            animateNumber('totalVotesCast', <?php echo $total_votes_cast; ?>, 2000); 
        };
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
