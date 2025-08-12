<?php
session_start();
include 'db.php';

if (!isset($_SESSION['student'])) {
    header("Location: student_login.php");
    exit();
}

$student_id = $_SESSION['student'];

// Fetch candidates ordered by position
$query = $conn->query("SELECT * FROM candidates ORDER BY position");

// Group candidates by position
$candidates = [];
while ($row = $query->fetch_assoc()) {
    $candidates[$row['position']][] = $row; // Grouping candidates by position
}


// Check if the student has already voted
$check = $conn->query("SELECT has_voted FROM voters WHERE id='$student_id'")->fetch_assoc();
$has_voted = $check['has_voted'];

$message = "";
if (isset($_SESSION['first_time_voted'])) {
    // Show success message only once
    $message = "✅ You have successfully cast your vote. Thank you for participating!";
    unset($_SESSION['first_time_voted']); // Remove the session variable
} elseif ($has_voted) {
    // If the user has voted before, show the already voted message
    $message = "✅ You have already cast your vote. Thank you for participating!";
}

// Fetch candidates and ensure all positions are shown
$sql = "SELECT id, position, given_name, middle_initial, last_name, 
       course, year, section, image_path, student_organization 
FROM candidates 
WHERE student_organization = 'SSC'
AND position != 'Senator'
ORDER BY 
    CASE 
        WHEN position = 'President' THEN 1
        WHEN position = 'VP of External Affairs' THEN 2
        WHEN position = 'VP of Internal Affairs' THEN 3
        WHEN position = 'Secretary' THEN 4
        WHEN position = 'Treasurer' THEN 5
        WHEN position = 'Auditor' THEN 6
        ELSE 999
    END";

$result = $conn->query($sql);

// Initialize the `$positions` array
$positions = [
    "President" => [],
    "VP of External Affairs" => [],
    "VP of Internal Affairs" => [],
    "Secretary" => [],
    "Treasurer" => [],
    "Auditor" => []
];

// Group candidates by position
while ($row = $result->fetch_assoc()) {
    if (!empty($row['id'])) {
        $positions[$row['position']][] = $row;
    }
}

// Fetch SCP Candidates based on voter's course
// Define grouped courses
$grouped_courses = [
    'ACT' => ['ACT', 'BSCS'],
    'EDUC' => ['BEED', 'BSEDENG', 'BSEDFIL', 'BSEDSS', 'BSEDMAT'],
    'CRIM' => ['BSCRIM', 'BSISM'],
    'BSBA' => ['BSBAFM', 'BSA'],
    'NURSING' => ['BSN'],         
    'HOSPITALITY' => ['BSHM']     
];

// Determine voter's course group
$voter_course = $conn->query("SELECT course FROM voters WHERE id='$student_id'")->fetch_assoc()['course'];

$course_group = null;
foreach ($grouped_courses as $group => $courses) {
    if (in_array($voter_course, $courses)) {
        $course_group = $group;
        break;
    }
}

// Fetch SCP Candidates for grouped courses
$sql_scp = "SELECT p.position, c.id, c.given_name, c.middle_initial, c.last_name, 
                   c.course, c.year, c.section, c.image_path, c.party_list
            FROM scp_positions p
            LEFT JOIN candidates c ON p.position = c.position
            WHERE c.course IN ('" . implode("','", $grouped_courses[$course_group]) . "')
            AND c.student_organization = 'SCP'  -- ✅ Added condition to filter SCP candidates only
            ORDER BY 
                CASE 
                    WHEN p.position = 'Governor' THEN 1
                    WHEN p.position = 'Vice Governor' THEN 2
                    WHEN p.position = 'Secretary' THEN 3
                    WHEN p.position = 'Treasurer' THEN 4
                    WHEN p.position = 'Auditor' THEN 5
                    WHEN p.position = 'Business Manager' THEN 6
                    WHEN p.position = 'Public Relation Officer' THEN 7
                    WHEN p.position = 'Sergeant at Arms' THEN 8
                    ELSE 999
                END,
                    last_name ASC";

$result_scp = $conn->query($sql_scp);
$scp_positions = [];
while ($row = $result_scp->fetch_assoc()) {
    $scp_positions[$row['position']][] = $row;
}


// Fetch voter details including full name
$voter_details = $conn->query("SELECT given_name, middle_name, last_name FROM voters WHERE id='$student_id'")->fetch_assoc();

$voter_full_name = $voter_details 
    ? $voter_details['given_name'] . " " . $voter_details['middle_name'] . " " . $voter_details['last_name'] 
    : "Unknown Voter"; // Fallback if details are missing

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CHCC e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="icon" href="image/CHCCI_Logo.png" type="image/png">

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    
    <style>
        body {
            user-select: none; /* Disable text selection */
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }

        input, textarea {
            user-select: auto; /* Allow input fields */
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            /* background: linear-gradient(135deg, #1e3c72, #2a5298); */
            color: white;
            padding: 10px;
            background-color:rgb(2, 66, 134);
            transition: background-color 0.8s ease-in-out; / /* Smooth transition effect */
        }

        body.green-bg {
            background-color: green !important; /* Green background when active */
        }

        .voting-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.2);
            width: 95%; /* Almost full width */
            max-width: 1200px; /* Limits width for large screens */
            height: auto;
            min-height: 85vh;
            text-align: center;
            color: #333;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .logout-button {
            position: fixed; /* Ensures it stays on top */
            top: 15px;
            right: 15px;
            background: #d9534f;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
            z-index: 1000; /* Ensures it appears above all elements */
        }

        .logout-button:hover {
            background: #c9302c;
        }

        .vote-icon {
            font-size: 40px;
            color: #1e3c72;
            margin-bottom: 10px;
        }

        h2 {
            font-size: 22px;
            margin-bottom: 15px;
        }

        .candidate-list {
            text-align: left;
            flex-grow: 1;
            overflow-y: auto;
            padding-right: 10px;
            margin-bottom: 15px;
            overflow-x: hidden !important;
        }

        .candidate {
            display: flex;
            align-items: center;
            padding: 12px;
            background: #f5f5f5;
            border-radius: 8px;
            margin-bottom: 10px;
            font-size: 16px;
            transition: background 0.3s;
        }

        .candidate:hover {
            background: #ddd;
        }

        .candidate input {
            margin-right: 10px;
            transform: scale(1.2);
        }

        button {
            width: 100%;
            background: #1e3c72;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }

        button:hover {
            background: #2a5298;
        }

        .message {
            margin-top: 10px;
            font-size: 14px;
            font-weight: bold;
            color: #1e3c72;
        }

        .footer {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }

        @media (max-width: 600px) {
            .candidate-list {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
            }

                .candidate {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    text-align: center;
                    padding: 10px;
                    background: #f5f5f5;
                    border-radius: 7px;
                    width: 100%; /* Ensures full width inside the grid column */
                }

                .candidate-img {
                    width: 70px; /* Adjust image size */
                    height: 90px;
                    object-fit: cover;
                    border-radius: 5px;
                }

                .candidate-info {
                    width: 100%;
                    background: rgba(0, 0, 0, 0.7);
                    color: white;
                    font-size: 14px;
                    padding: 5px;
                    border-radius: 0 0 5px 5px;
                    text-align: center;
                }
            }


        /* Hide default radio button */
        .candidate input[type="radio"] {
            display: none;
        }

        /* Default candidate styling */


        .candidate {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 12px;
            background: #f5f5f5;
            border-radius: 8px;
            font-size: 16px;
            transition: background 0.3s ease-in-out;
            gap: 10px;
            min-width: 150px;
            max-width: 200px;
            text-align: center;
            cursor: pointer;
            position: relative;
        }

        .candidate-img {
            width: 100px;
            height: 120px;
            border-radius: 5px;
            object-fit: cover;
            border: 2px solid rgb(255, 255, 255);
            transition: all 0.3s ease-in-out;
        }

        .candidate input[type="radio"]:checked + .candidate-img {
            border-color: green;
            border-width: 5px;
            box-shadow: 0px 0px 10px rgba(0, 128, 0, 0.5);
        }

        /* Styling for text below the image */
        .candidate-text {
            background: rgba(0, 0, 0, 0.1);
            color: black;
            font-size: 14px;
            font-weight: bold;
            padding: 5px;
            border-radius: 5px;
            width: 100%;
        }




        .candidate-list {
            display: flex;
            flex-wrap: wrap; /* Allows wrapping for multiple candidates */
            justify-content: center; /* Centers the candidates */
            gap: 15px;
            padding: 10px;
        }

        /* Title for each position */
        .position-category {
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0 10px;
            text-align: center;
        }

        /* Adjust grid on smaller screens */
        @media (max-width: 768px) {
            .candidate-list {
                flex-direction: column;
                align-items: center;
            }
        }


         /* Senator Section */
         .senator-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(120px, 1fr)); /* Smaller columns */
            gap: 2px; /* Reduced gap */
            margin-top: 10px;
            padding: 5px;
            justify-content: center;
            width: fit-content; /* Ensures the grid is not too wide */
            margin: auto; /* Centers the grid */
        }

        /* Senator Options (Smaller Size) */
        .senator-option {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
            background: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 1px 1px 3px rgba(0, 0, 0, 0.15);
            transition: 0.2s;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            max-width: 300px;
            margin: auto;
            flex-direction: column; /* Stack content in column */
            text-align: center; /* Center text */
        }

        .senator-option img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 0 10px rgba(0, 123, 255, 0.8);
            margin-bottom: 5px; /* Add space between image and text */
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .senator-option {
                max-width: 90%; /* Adjust width for smaller screens */
            }
        }

        @media (max-width: 480px) {
            .senator-option {
                font-size: 14px; /* Reduce text size on very small screens */
                max-width: 95%;
            }

            .senator-option img {
                width: 70px;
                height: 70px; /* Slightly smaller image on small screens */
            }
        }

        .senator-option:hover {
            background: #f1f1f1;
        }

        .senator-option input {
            display: none;
        }

        /* Circle Selector */
        .senator-circle {
            width: 12px; /* Smaller circle */
            height: 12px;
            border-radius: 50%;
            border: 2px solid #1e3c72;
            margin-bottom: 5px;
            /* margin-right: 8px; Reduced spacing */
        }

        .senator-option input:checked + .senator-circle {
            background: #1e3c72;
        }

        .no-candidates {
            color: #888; 
            font-style: italic;
            padding: 10px 0;
        }

        .voter-info {
            background: #e3f2fd;  /* Light blue background */
            color: #1e3c72;       /* Dark blue text */
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-weight: bold;
        }

        /* Modal Design */
        .modal {
            display: none; /* Hidden by default */
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6); /* Dark transparent background */
            backdrop-filter: blur(5px); /* Blurred background effect */
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            animation: fadeIn 0.3s ease-in-out;
        }

        .modal-title {
            font-size: 20px;
            color: #1e3c72;
            margin-bottom: 10px;
        }

        .platform-text {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            text-align: left;
            max-height: 300px;
            overflow-y: auto; /* Scrollable content */
            border-left: 5px solid #1e3c72;
            color: #333;
            font-weight: 500;
            line-height: 1.5;
        }

        .close-btn {
            /* position: absolute; */
            top: 10px;
            right: 10px;
            background: #f8f9fa; /* Same color as modal background */
            border: 2px solid #d9534f; /* Red border for visibility */
            color: #d9534f; 
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            cursor: pointer;
        }

        .close-btn:hover {
            background: #d9534f;  /* Red background on hover */
            color: #fff;           /* White text on hover */
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .scp-header {
            background: linear-gradient(135deg, #28a745, #218838);  /* Vibrant green gradient */
            color: #ffffff;  /* Clean white text */
            padding: 15px 25px;  /* Balanced padding */
            border-radius: 8px;  /* Rounded corners for smooth design */
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);  /* Slight shadow for emphasis */
            text-transform: uppercase;  /* Capitalize text for boldness */
            letter-spacing: 2px;  /* Improved readability */
            text-align: center;  /* Centered text */
            font-weight: bold;  /* Strong emphasis */
            margin-bottom: 20px;  /* Space before the next content */
        }

        .ssc-title {
            background: linear-gradient(135deg, #1e3c72, #2a5298);  /* Deep blue gradient for leadership */
            color: #ffffff;  /* Clean white text for contrast */
            padding: 15px 25px;  /* Balanced padding */
            border-radius: 8px;  /* Rounded corners for smooth design */
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);  /* Subtle shadow for emphasis */
            text-transform: uppercase;  /* Capitalized text for boldness */
            letter-spacing: 2px;  /* Improved readability */
            text-align: center;  /* Centered text */
            font-weight: bold;  /* Strong emphasis */
            margin-bottom: 20px;  /* Space before the next content */
        }

        .hr-glow-blue {
            border: 0;
            height: 4px;
            background: linear-gradient(90deg, #1e3c72, #2a5298); /* Blue gradient for leadership */
            border-radius: 5px;
            box-shadow: 0 0 8px rgba(42, 82, 152, 0.8); /* Glowing effect */
            margin: 20px 0;
        }

        .hr-glow-green {
            border: 0;
            height: 4px;
            background: linear-gradient(90deg, #1e6f50, #28a745); /* Green gradient for SCP */
            border-radius: 5px;
            box-shadow: 0 0 8px rgba(40, 167, 69, 0.8); /* Glowing effect */
            margin: 20px 0;
        }

        /* Checkmark Icon */
        .checkmark {
            position: absolute;
            top: 5px;
            right: 15px;
            width: 25px;
            height: 25px;
            background: green;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 16px;
            font-weight: bold;
            box-shadow: 0px 0px 10px rgba(0, 128, 0, 0.5);
            opacity: 0; /* Initially hidden */
            transition: opacity 0.3s ease-in-out;
        }

        /* Show checkmark when radio is selected */
        .candidate input[type="radio"]:checked ~ .checkmark {
            opacity: 1;
        }

        /* Adjust candidate image border when selected */
        .candidate input[type="radio"]:checked + .candidate-img::after {
            content: "✔";  /* Unicode checkmark */
            font-size: 32px; /* Size of the checkmark */
            color: white; /* White checkmark */
            font-weight: bold;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%); /* Centers the checkmark */
            background: rgba(0, 128, 0, 0.8); /* Green background */
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0px 0px 10px rgba(0, 128, 0, 0.5);
        }

        /* Custom Success Message */
        .success-message {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #28a745; /* Green */
            color: white;
            padding: 20px 30px; /* More padding for better visibility */
            border-radius: 10px;
            box-shadow: 0px 4px 15px rgba(0, 0, 0, 0.3);
            display: none;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            z-index: 1000;
            opacity: 0; /* Initially hidden */
        }

        /* Show and animate message */
        .success-message.show {
            display: block;
            animation: fadeInOut 3s ease-in-out;
        }

        /* Fade In & Out Animation */
        @keyframes fadeInOut {
            0% { opacity: 0; transform: translate(-50%, -55%); }
            10% { opacity: 1; transform: translate(-50%, -50%); }
            90% { opacity: 1; }
            100% { opacity: 0; transform: translate(-50%, -55%); }
        }

        /* Popup Overlay */
        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4); /* Dark semi-transparent background */
            backdrop-filter: blur(5px); /* Apply blur effect */
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        /* Popup Box */
        .popup-box {
            background: white;
            width: 90%;
            max-width: 450px;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            animation: fadeIn 0.5s ease-in-out;
        }

        /* Popup Heading */
        .popup-box h2 {
            font-size: 22px;
            margin-bottom: 10px;
            color: #007BFF;
        }

        /* Popup Text */
        .popup-box p {
            font-size: 16px;
            color: #333;
            line-height: 1.6;
            text-align: justify;
        }

        /* Popup Button */
        .popup-box button {
            margin-top: 15px;
            padding: 10px 15px;
            background: #007BFF;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.3s;
        }

        .popup-box button:hover {
            background: #0056b3;
        }

        /* Fade-in Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        #instructionPopup {
            display: none; /* Hide the popup by default */
        }

        /* Disable scrolling */
        .no-scroll {
            overflow: hidden;
            height: 100vh;
        }

        /* Custom Alert Styling */
        .alert-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5); /* Dark background */
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0; /* Start invisible */
            visibility: hidden;
            transition: opacity 0.3s ease-in-out, visibility 0.3s ease-in-out;
        }

        .alert-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0px 0px 15px rgba(0, 0, 0, 0.3);
            width: 300px;
            max-width: 80%;
            transform: translateY(-20px);
            transition: transform 0.3s ease-in-out;
        }

        /* Show animation */
        .alert-container.show {
            opacity: 1;
            visibility: visible;
        }

        .alert-container.show .alert-box {
            transform: translateY(0);
        }

        .alert-icon {
            font-size: 30px;
            color: #ffcc00;
            display: block;
            margin-bottom: 10px;
        }

        .close-btn-1 {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            margin-top: 10px;
            cursor: pointer;
            border-radius: 5px;
            font-size: 16px;
            transition: background 0.3s ease-in-out;
        }

        .close-btn-1:hover {
            background: #0056b3;
        }

        #vote-summary {
    display: flex;
    justify-content: center;
    margin-top: 20px;
}

#vote-summary ul {
    display: grid;
    grid-template-columns: repeat(2, 1fr); /* Ensures exactly 2 columns */
    gap: 1px;
    padding: 0;
    list-style: none;
    max-width: 600px; /* Adjust width as needed */
}

#vote-summary li {
    display: flex;
    align-items: center;
    background: #f8f9fa;
    padding: 10px;
    border-radius: 10px;
    box-shadow: 0px 2px 5px rgba(0, 0, 0, 0.1);
    text-align: center;
    min-width: 250px; /* Ensures equal size */
}

#vote-summary img {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    margin-right: 10px;
}
    </style>
</head>
<body>

    <a href="logout.php" class="logout-button">Logout <i class="fas fa-sign-out-alt"></i></a>
    <div class="voting-container">
    <div class="voter-info">
        <p>🗳️ Welcome, <br><strong><?= htmlspecialchars($voter_full_name) ?></strong></p>
    </div>

        <i class="fas fa-vote-yea vote-icon"></i> 
        <h2>e-Voting System - Cast Your Vote</h2>

        <?php if ($has_voted): ?>
            <div class="message"><?= $message ?></div>
        
        <?php else: ?>
        <form id="voteForm">

        <input type="hidden" name="id" value="<?= $_SESSION['student'] ?>">

            <!-- Other Positions (Except Senator) -->
            <!-- SSC POSITIONS -->
            <h2 class="ssc-title">Supreme Student Council (SSC) Candidates</h2>
            <?php foreach ($positions as $position => $candidates_list): ?>
                <div class="position-category">
                    <?= htmlspecialchars($position) ?> / Vote for 1
                </div>

                <div class="candidate-list position-row">
                    <?php 
                        $ssc_candidates = array_filter($candidates_list, function ($row) {
                            return isset($row['student_organization']) && trim($row['student_organization']) === 'SSC';
                        });        
                    ?>

                    <?php if (empty($ssc_candidates)): ?>
                        <div class="no-candidates"><i>No SSC candidates available for this position.</i></div>
                    <?php else: ?>
                        <?php foreach ($ssc_candidates as $row): ?>
                            <label class="candidate">
                                <input type="radio" name="candidate_id[<?= htmlspecialchars($position) ?>]" 
                                    value="<?= htmlspecialchars($row['id']) ?>" 
                                    onclick="toggleRadio(this)">

                                <img src="<?= !empty($row['image_path']) ? htmlspecialchars($row['image_path']) : 'uploads/no-image.png' ?>" 
                                    alt="Candidate Image" 
                                    class="candidate-img">
                                    <div class="checkmark">✔</div>
                                    

                                <div class="candidate-info">
                                    <strong>
                                        <?= htmlspecialchars($row['given_name'] . " " . $row['middle_initial'] . " " . $row['last_name']) ?>
                                    </strong>
                                    <br>
                                    (<?= htmlspecialchars($row['course'] . " " . $row['year'] . "-" . $row['section']) ?>)
                                    <br>
                                    <strong>Party List:</strong> <?= htmlspecialchars($row['party_list'] ?? 'Independent') ?>
                                </div>

                                <?php if ($position === 'President'): ?>
                                    <button type="button" onclick="viewPlatform(<?= htmlspecialchars($row['id']) ?>)">View Platform</button>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <hr class="hr-glow-blue">
            <?php endforeach; ?>

            <!-- Senator Section (Moved Below Vice President) -->
            <?php if (isset($candidates["Senator"])): ?>
                <div class="position-category">Senator / Vote for 7</div>

                <?php
                // Sort senators alphabetically by last name
                if (isset($candidates["Senator"]) && is_array($candidates["Senator"])) {
                    usort($candidates["Senator"], function ($a, $b) {
                        return strcmp($a['last_name'], $b['last_name']);
                    });
                }
                ?>

                <div class="senator-grid">
                    <?php foreach ($candidates["Senator"] as $row): ?>
                        <label class="senator-option">
                            <input type="checkbox" name="senator_ids[]" 
                                value="<?= $row['id'] ?>" 
                                class="senator-checkbox"
                                onclick="limitSenators()">

                            <div class="senator-circle"></div>
                            <!-- Candidate Image -->
                            <img src="<?= !empty($row['image_path']) ? htmlspecialchars($row['image_path']) : 'uploads/no-image.png' ?>" 
                                alt="Candidate Image" 
                                class="candidate-img" 
                                style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; border: 3px solid white; box-shadow: 0 0 10px rgba(0, 123, 255, 0.8);">

                            <?= htmlspecialchars($row['given_name'] . " " . $row['middle_initial'] . " " . $row['last_name']) ?>
                            (<?= htmlspecialchars($row['course'] . " " . $row['year'] . "-" . $row['section']) ?>)
                        </label>
                    <?php endforeach; ?>
                </div><br>
                <hr class="hr-glow-blue">
            <?php endif; ?><br>

            <!-- SCP POSITIONS -->
            <h2 class="scp-header">Student Council Positions (SCP)</h2>
            <?php foreach ($scp_positions as $position => $candidates_list): ?>
                <div class="position-category"><?= htmlspecialchars($position) ?> / Vote for 1</div>
                <div class="candidate-list position-row">
                    <?php if (empty($candidates_list)): ?>
                        <div class="no-candidates"><i>No candidates available for this position.</i></div>
                    <?php else: ?>
                        <?php foreach ($candidates_list as $row): ?>
                            <label class="candidate">
                                <input type="radio" name="scp_candidate_id[<?= htmlspecialchars($position) ?>]" 
                                    value="<?= htmlspecialchars($row['id']) ?>" 
                                    onclick="toggleRadio(this)">
                                <img src="<?= !empty($row['image_path']) ? htmlspecialchars($row['image_path']) : 'uploads/no-image.png' ?>" 
                                    alt="Candidate Image" 
                                    class="candidate-img">
                                    <div class="checkmark">✔</div>
                                <div class="candidate-info">
                                    <strong>
                                        <?= htmlspecialchars($row['given_name'] . " " . $row['middle_initial'] . " " . $row['last_name']) ?>
                                    </strong>
                                    <br>
                                    (<?= htmlspecialchars($row['course'] . " " . $row['year'] . "-" . $row['section']) ?>)
                                    <br>
                                    <strong>Party List:</strong> <?= htmlspecialchars($row['party_list'] ?? 'Independent') ?>
                                </div>

                                <?php if ($position === 'Governor'): ?>
                                    <button type="button" onclick="viewPlatform(<?= htmlspecialchars($row['id']) ?>)">View Platform</button>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <hr class="hr-glow-green">
            <?php endforeach; ?>

            <button type="submit">Submit Vote</button>
        </form>
        <?php endif; ?>

        <script>
            document.addEventListener("DOMContentLoaded", function () {
    let scpHeader = document.querySelector(".scp-header"); // SCP section
    let body = document.body; // Get body element

    window.addEventListener("scroll", function () {
        let scpPosition = scpHeader.getBoundingClientRect().top; // SCP header position
        let windowHeight = window.innerHeight; // Window height

        if (scpPosition <= windowHeight / 2) {
            body.classList.add("green-bg"); // Apply green background smoothly
        } else {
            body.classList.remove("green-bg"); // Revert to original gradient
        }
    });
});
        </script>

        <!-- Platform Modal -->
        <div id="platformModal" class="modal">
            <div class="modal-content">
                <span class="close-btn" onclick="closePlatformModal()">&times;</span>
                <h3 class="modal-title">📜 Candidate's Platform</h3>
                <div id="platformContent" class="platform-text">Loading...</div>
            </div>
        </div>

        <!-- Instruction Popup -->
        <div id="instructionPopup" class="popup-overlay">
            <div class="popup-box">
                <h2>🗳️ Welcome to the Voting System!</h2>
                <p id="instructionContent">Loading...</p>
                <button onclick="closePopup()">Got it!</button>
            </div>
        </div>


        <script>
            document.addEventListener("DOMContentLoaded", function () {
                if (localStorage.getItem("seenInstructions")) {
                    document.getElementById("instructionPopup").remove(); // Remove popup from DOM
                } else {
                    showInstructionPopup();
                }
            });

            function showInstructionPopup() {
                let popup = document.getElementById("instructionPopup");
                let content = document.getElementById("instructionContent");

                // General voting instructions
                let instructionText = `
                    Welcome to the official student voting system! 🎉<br><br>
                    🗳️ <b>How to Vote:</b><br>
                    ✅ Select your preferred candidates for each position.<br>
                    ✅ Double-check your choices before submitting.<br>
                    ✅ Your vote is <b>final</b> once submitted.<br><br>
                    <b>Remember:</b> Your voice matters! Make an informed decision and vote wisely. 💡
                `;

                content.innerHTML = instructionText;
                popup.style.display = "flex";

                document.body.classList.add("no-scroll");
            }

            // Close popup and remember user choice
            function closePopup() {
                document.getElementById("instructionPopup").style.display = "none";
                localStorage.setItem("seenInstructions", "true"); // Store in localStorage

                document.body.classList.remove("no-scroll");
            }
        </script>


        <script>
            function viewPlatform(candidateId) {
                const modal = document.getElementById("platformModal");
                const platformContent = document.getElementById("platformContent");

                // Show loading text
                platformContent.innerHTML = "Loading...";

                // Show the modal
                modal.style.display = "flex";

                fetch(`view_platform.php?id=${candidateId}`)
                    .then(response => response.json())
                    .then(data => {
                        platformContent.innerHTML = `<p>${data.platform.replace(/\n/g, '<br>')}</p>`;
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        platformContent.innerHTML = "❌ Failed to load platform information.";
                    });
            }

            function closePlatformModal() {
                const modal = document.getElementById("platformModal");
                modal.style.display = "none";
            }

            // Close modal if user clicks outside the content
            window.onclick = function(event) {
                const modal = document.getElementById("platformModal");
                if (event.target === modal) {
                    modal.style.display = "none";
                }
            }
        </script>


        <!-- <script>
            function viewPlatform(candidateId) {
                fetch(`view_platform.php?id=${candidateId}`)
                    .then(response => response.json())
                    .then(data => {
                        alert(`📜 Platform:\n\n${data.platform}`);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert("❌ Failed to load platform information.");
                    });
            }
        </script> -->


        <script>
            document.getElementById('voteForm').addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent normal form submission

            const formData = new FormData(this);

            fetch('submit_vote.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccessMessage(data.message);
                    
                    // Hide the voting form after success
                    document.querySelector('.voting-container').innerHTML = `
                        <div class="message"> ${data.message}</div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("❌ An error occurred. Please try again.");
            });
        });

        // Function to Show Success Message
        function showSuccessMessage(message) {
            let successBox = document.createElement('div');
            successBox.className = 'success-message show';
            successBox.innerText = message;

            document.body.appendChild(successBox);

            // Remove message after 3 seconds
            setTimeout(() => {
                successBox.classList.remove('show');
                setTimeout(() => successBox.remove(), 500); // Delay removal for smooth transition
            }, 3000);
        }

        </script>

        <script>

            function toggleRadio(radio) {
                if (radio.checked) {
                    if (radio.dataset.selected === "true") {
                        radio.checked = false;
                        radio.dataset.selected = "false";
                    } else {
                        radio.dataset.selected = "true";
                    }
                }
            }
            
            function limitSenators() {
                let checkboxes = document.querySelectorAll(".senator-checkbox");
                let checkedCount = document.querySelectorAll(".senator-checkbox:checked").length;

                if (checkedCount > 7) {
                    // Show the alert smoothly
                    let alertBox = document.getElementById("custom-alert");
                    alertBox.classList.add("show");

                    // Uncheck the last selected checkbox
                    event.target.checked = false;
                }
            }

            // Function to close the alert box smoothly
            function closeAlert() {
                let alertBox = document.getElementById("custom-alert");
                alertBox.classList.remove("show");
            }

        </script>

        <div id="custom-alert" class="alert-container">
            <div class="alert-box">
                <span class="alert-icon">⚠️</span>
                <p>You can only select up to <strong>7 senators</strong>!</p>
                <button class="close-btn-1" onclick="closeAlert()">OK</button>
            </div>
        </div>


        <script>
            document.addEventListener("keyup", function (event) {
                if (event.key === "PrintScreen") {
                    alert("📸 Screenshot is disabled!");
                    event.preventDefault();
                }
            });

            document.addEventListener("keydown", function (event) {
                if (event.ctrlKey && event.key === "p") {
                    alert("🖨️ Printing is disabled!");
                    event.preventDefault();
                }
            });

            // Disable Right Click
            document.addEventListener("contextmenu", function (event) {
                event.preventDefault();
            });

            // Disable Ctrl + C, Ctrl + X, Ctrl + V, Ctrl + U, Ctrl + Shift + I
            document.addEventListener("keydown", function (event) {
                if (event.ctrlKey && (event.key === "c" || event.key === "x" || event.key === "v" || event.key === "u")) {
                    alert("🚫 Copying content is disabled!");
                    event.preventDefault();
                }
                // if (event.ctrlKey && event.shiftKey && event.key === "I") {
                //     alert("🚫 Developer Tools are disabled!");
                //     event.preventDefault();
                // }
            });
        </script>

<div id="vote-summary"></div>

    <script>
        fetch('voter_votes_summary.php')
    .then(response => response.json())
    .then(data => {
        let summaryHTML = `
            
            <ul style="list-style: none; padding: 0; display: flex; flex-direction: column; align-items: center;">
        `;

        if (Object.keys(data).length === 0) {
            summaryHTML += "<p style='text-align: center; color: gray;'>⚠️ No votes recorded.</p>";
        } else {
            for (let position in data) {
                data[position].forEach(candidate => {
                    summaryHTML += `
                        <li style="display: flex; align-items: center; justify-content: center; margin-bottom: 10px; text-align: center;">
                            <img src="${candidate.image || 'uploads/no-image.png'}" 
                                 alt="Candidate" 
                                 width="50" height="50" 
                                 style="border-radius: 50%; margin-right: 10px; border: 2px solid #007bff;">
                            <div>
                                <strong>${candidate.name}</strong> <br> 
                                <span style="color: #007bff;">${position}</span> <br>
                                <span style="font-size: 14px; color: gray;">(${candidate.course} ${candidate.year}-${candidate.section})</span>
                            </div>
                        </li>
                    `;
                });
            }
        }

        summaryHTML += "</ul>";
        document.getElementById('vote-summary').innerHTML = summaryHTML;
    })
    .catch(error => {
        console.error("Error fetching vote summary:", error);
        document.getElementById('vote-summary').innerHTML = "<p style='text-align: center; color: red;'>❌ Error loading your votes.</p>";
    });


    </script>

        <p class="footer">© 2025 e-Voting System | CHCC MIS OFFICE</p>
    </div>

</body>

</html>
