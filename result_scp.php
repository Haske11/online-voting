<?php
include 'db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Voting Results | e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: url('image/chcc_background.jpeg') no-repeat center center fixed;
            background-size: cover;
            color: #333;
            padding: 20px;
            text-align: center;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: auto;
            background: rgba(255, 255, 255, 0.8); /* White with 80% opacity */
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.2);
        }


        h2 {
            color: #1e3c72;
        }

        .back-btn {
            padding: 10px 15px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 10px;
        }

        .back-btn:hover {
            background: #0056b3;
        }

        .position-section {
            margin-bottom: 20px;
            padding: 15px;
            border-bottom: 2px solid #ddd;
        }

        .position-title {
            font-size: 20px;
            font-weight: bold;
            color: #2a5298;
            text-align: left;
        }

        .candidate-list {
            list-style: none;
            padding: 0;
        }

        .candidate-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f1f1f1;
            padding: 10px;
            margin: 5px 0;
            border-radius: 8px;
            transition: transform 0.5s ease-in-out, background 0.3s;
        }

        .candidate-item.highlight {
            background: yellow !important;
            transition: background-color 1.5s ease-in-out;
        }


        .candidate-item img {
            width: 50px; /* Adjust width as needed */
            height: 60px; /* Adjust height as needed */
            border-radius: 5px; /* Optional: Slightly rounded corners */
            object-fit: cover;
            margin-right: 10px;
        }

        .candidate-info {
            display: flex;
            align-items: center;
            text-align: left;
            flex-grow: 1;
        }

        .candidate-name {
            font-weight: bold;
            margin-left: 10px;
        }

        .vote-count {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
        }

        /* Loading state */
        .loading {
            font-size: 18px;
            color: #888;
        }

        .candidate-info small {
            display: block;
            font-size: 12px;
            color: #555;
        }

        .candidates-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .position-section {
            width: 48%; /* Two columns */
            box-sizing: border-box;
            background: #fff;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
        }

        @media (max-width: 768px) {
            .position-section {
                width: 100%; /* Stack in one column on smaller screens */
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <button class="back-btn" onclick="history.back()">⬅ Back</button>
        <h2>SCP Live Voting Results for 
            <?php 
            // Get the 'course' parameter from the URL
            $selectedCourse = isset($_GET['course']) ? htmlspecialchars($_GET['course']) : 'All Courses';
            echo $selectedCourse; 
            ?>
        </h2>

        <!-- Dynamic Position Buttons -->
        <div class="position-buttons">
            <p class="loading">Loading positions...</p>
        </div>

        <div class="candidates-container">
            <p class="loading">Loading results...</p>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let previousResults = {};

        function getQueryParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param);
}

function fetchResults() {
    const selectedCourse = getQueryParam('course'); // Get 'course' parameter from URL
    const fetchUrl = `fetch_results_scp.php${selectedCourse ? '?course=' + encodeURIComponent(selectedCourse) : ''}`;

    fetch(fetchUrl)
        .then(response => response.json())
        .then(data => {
            const resultsContainer = document.querySelector('.candidates-container');
            const positionButtonsContainer = document.querySelector('.position-buttons');

            resultsContainer.innerHTML = ''; // Clear previous results
            positionButtonsContainer.innerHTML = ''; // Clear previous buttons

            if (Object.keys(data).length === 0) {
                resultsContainer.innerHTML = '<p style="color:red;">No votes recorded yet.</p>';
                positionButtonsContainer.innerHTML = '<p style="color:red;">No positions available.</p>';
                return;
            }

            Object.keys(data).forEach(position => {
                const positionButton = document.createElement('button');
                positionButton.classList.add('position-btn');
                positionButton.innerText = position;
                positionButton.onclick = function() {
                    document.getElementById(position.replace(/\s+/g, '-')).scrollIntoView({ behavior: 'smooth' });
                };
                positionButtonsContainer.appendChild(positionButton);

                const positionDiv = document.createElement('div');
                positionDiv.classList.add('position-section');
                positionDiv.id = position.replace(/\s+/g, '-');
                positionDiv.innerHTML = `<h3 class="position-title">${position}</h3>`;

                const candidateList = document.createElement('ul');
                candidateList.classList.add('candidate-list');

                data[position].sort((a, b) => b.votes - a.votes);

                data[position].forEach(candidate => {
                    const candidateItem = document.createElement('li');
                    candidateItem.classList.add('candidate-item');
                    candidateItem.dataset.id = candidate.id;

                    candidateItem.innerHTML = `
                        <div class="candidate-info">
                            <img src="${candidate.image}" alt="${candidate.name}">
                            <div>
                                <span class="candidate-name">${candidate.name}</span><br>
                                <small>${candidate.course} - ${candidate.year}${candidate.section}</small> <!-- Added details -->
                            </div>
                        </div>
                        <span class="vote-count">${candidate.votes} votes</span>
                    `;

                    candidateList.appendChild(candidateItem);
                });

                positionDiv.appendChild(candidateList);
                resultsContainer.appendChild(positionDiv);

                animateCandidates(position, data[position]);
            });

            previousResults = JSON.parse(JSON.stringify(data));
        })
        .catch(error => {
            console.error("Error fetching results:", error);
            document.querySelector('.candidates-container').innerHTML = '<p style="color:red;">Error loading results. Please check the console.</p>';
        });
}

// Auto-refresh results every 3 seconds
setInterval(fetchResults, 3000);

// Load results on page load
fetchResults();


function animateCandidates(position, candidates) {
    const positionSection = document.getElementById(position.replace(/\s+/g, '-'));
    if (!positionSection) return;

    const candidateList = positionSection.querySelector('.candidate-list');
    if (!candidateList) return;

    let candidateElements = [...candidateList.children];

    candidates.forEach((candidate, index) => {
        let existingCandidate = candidateList.querySelector(`[data-id='${candidate.id}']`);

        if (existingCandidate) {
            const voteCountElement = existingCandidate.querySelector('.vote-count');
            const previousVoteCount = previousResults[position]?.find(c => c.id === candidate.id)?.votes || 0;

            // **Update Vote Count with Smooth Animation**
            if (candidate.votes !== previousVoteCount) {
                let startValue = previousVoteCount;
                let endValue = candidate.votes;
                let duration = 500; // Duration of animation in ms
                let stepTime = 20; // Interval update in ms
                let steps = duration / stepTime;
                let stepIncrement = (endValue - startValue) / steps;
                let currentValue = startValue;

                let counter = setInterval(() => {
                    currentValue += stepIncrement;
                    voteCountElement.textContent = Math.round(currentValue) + " votes";
                    if (currentValue >= endValue) {
                        voteCountElement.textContent = endValue + " votes";
                        clearInterval(counter);
                    }
                }, stepTime);
            }

            let newIndex = candidates.findIndex(c => c.id === candidate.id);
            let previousIndex = previousResults[position]?.findIndex(c => c.id === candidate.id);

            // **Highlight candidate only if they move up in ranking**
            if (newIndex === 0 && previousIndex !== 0) {
                existingCandidate.classList.add("highlight");
                setTimeout(() => {
                    existingCandidate.classList.remove("highlight");
                }, 1500); // Remove highlight after 1.5 seconds
            }

            // **Rearrange candidate in the DOM only if position changed**
            if (newIndex !== previousIndex) {
                $(existingCandidate).fadeOut(200, function () {
                    $(this).remove();
                    if (newIndex === 0) {
                        $(this).prependTo(candidateList).fadeIn(300);
                    } else {
                        $(this).insertAfter(candidateList.children[newIndex - 1]).fadeIn(300);
                    }
                });
            }
        }
    });
}






// Auto-refresh results every 3 seconds
setInterval(fetchResults, 3000);

// Load results on page load
fetchResults();


    </script>


    <style>
        .position-buttons {
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .position-btn {
            padding: 8px 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .position-btn:hover {
            background: #218838;
        }
    </style>

</body>

</html>
