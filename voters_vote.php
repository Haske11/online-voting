<?php
session_start();
include 'db.php';

// Fetch all voters who have voted
$voters_query = $conn->query("SELECT id, given_name, last_name, course, year_level, section FROM voters WHERE has_voted = 1");

// Prepare an array to store voter votes
$voter_votes = [];

while ($voter = $voters_query->fetch_assoc()) {
    $voter_id = $voter['id'];
    
    // Fetch the votes of this voter, including position allowed votes
    $votes_query = $conn->query("
        SELECT c.position, p.allowed_votes, c.given_name, c.middle_initial, c.last_name 
        FROM votes v 
        JOIN candidates c ON v.candidate_id = c.id 
        JOIN positions p ON c.position = p.position
        WHERE v.voter_id = '$voter_id'
        AND c.student_organization = 'SSC'
    ");

    // Store voter name, course, year, and section
    $voter_votes[$voter_id] = [
        'name' => $voter['given_name'] . " " . $voter['last_name'],
        'course' => $voter['course'],
        'year_level' => $voter['year_level'],
        'section' => $voter['section'],
        'votes' => []
    ];

    while ($vote = $votes_query->fetch_assoc()) {
        $position = $vote ['position'];

        // Ensure SCP data structure exists before appending data
        if (!isset($voter_votes[$voter_id]['votes'][$position])) {
            $voter_votes[$voter_id]['votes'][$position] = [
                'allowed_votes' => 1,  // Default SCP vote count is 1
                'candidates' => []
            ];
        }

        $voter_votes[$voter_id]['votes'][$vote['position']]['allowed_votes'] = $vote['allowed_votes'];
        $voter_votes[$voter_id]['votes'][$vote['position']]['candidates'][] = 
            $vote['given_name'] . " " . $vote['middle_initial'] . " " . $vote['last_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Votes | e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
            color: #333;
            padding: 20px;
        }
        .container {
            width: 90%;
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.2);
        }
        h2 {
            text-align: center;
            color: #1e3c72;
        }
        .search-box {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 16px;
        }
        .voter-section {
            margin-bottom: 20px;
            padding: 15px;
            border-bottom: 2px solid #ddd;
        }
        .voter-name {
            font-size: 18px;
            font-weight: bold;
            color: #2a5298;
        }
        .position-category {
            font-weight: bold;
            color: #333;
            margin-top: 10px;
        }
        .candidate-list {
            margin-left: 15px;
            color: #555;
        }
        .no-votes {
            color: red;
            font-style: italic;
        }
        .back-button {
            display: inline-block;
            margin-bottom: 10px;
            padding: 10px 15px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
        }
        .back-button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>

<div class="container">
    <a href="javascript:history.back()" class="back-button"><i class="fas fa-arrow-left"></i> Back</a>
    <h2>SSC Voter Votes - e-Voting System</h2>
    <input type="text" id="searchBox" class="search-box" placeholder="Search Voter by Name...">

    <div id="voterList">
        <?php if (empty($voter_votes)): ?>
            <p style="text-align: center; color: red;">No votes have been cast yet.</p>
        <?php else: ?>
            <?php foreach ($voter_votes as $voter): ?>
                <div class="voter-section">
                    <div class="voter-name"> 
                    <?= htmlspecialchars($voter['name']) ?>
                        <span style="font-size: 14px; color: #666;">
                            <?= htmlspecialchars($voter['section']) ?>
                        </span>
                    </div>
                    
                    <?php if (!empty($voter['votes'])): ?>
                        <?php foreach ($voter['votes'] as $position => $data): ?>
                            <div class="position-category"> <?= htmlspecialchars($position) ?> / Vote for <?= htmlspecialchars($data['allowed_votes']) ?> </div>
                            <div class="candidate-list">
                                <?= implode(", ", array_map('htmlspecialchars', $data['candidates'])) ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-votes">No votes recorded.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    document.getElementById("searchBox").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let voterSections = document.querySelectorAll(".voter-section");

        voterSections.forEach(section => {
            let voterName = section.querySelector(".voter-name").innerText.toLowerCase();
            section.style.display = voterName.includes(filter) ? "block" : "none";
        });
    });
</script>

</body>
</html>
