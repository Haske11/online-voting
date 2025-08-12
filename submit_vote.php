<?php
session_start();
include 'db.php';

header('Content-Type: application/json'); // Ensure JSON response

if (!isset($_SESSION['student'])) {
    echo json_encode(['success' => false, 'message' => '❌ Error: Voter ID is missing.']);
    exit();
}

$student_id = $_SESSION['student']; // Get voter ID from session

// Check if the voter has already voted
$checkStmt = $conn->prepare("SELECT has_voted FROM voters WHERE id = ?");
$checkStmt->bind_param("i", $student_id);
$checkStmt->execute();
$result = $checkStmt->get_result();
$voter = $result->fetch_assoc();
$checkStmt->close();

if (!$voter) {
    echo json_encode(['success' => false, 'message' => '❌ Error: Voter record not found.']);
    exit();
}

if ($voter['has_voted']) {
    echo json_encode(['success' => false, 'message' => '⚠️ You have already voted!']);
    exit();
}

// Check if any candidates were selected
// if (!isset($_POST['candidate_id']) && !isset($_POST['senator_ids']) && !isset($_POST['scp_candidate_id'])) {
//     echo json_encode(['success' => false, 'message' => '⚠️ No candidates selected!']);
//     exit();
// }

// Start transaction to prevent partial updates
$conn->begin_transaction();

try {
    $timestamp = date("Y-m-d H:i:s"); // Get current timestamp

    // Process SSC votes
    if (!empty($_POST['candidate_id'])) {
        foreach ($_POST['candidate_id'] as $position => $candidate_id) {
            $organization = 'SSC'; // Add organization for SSC
            $stmt = $conn->prepare("UPDATE candidates SET votes = votes + 1 WHERE id = ?");
            $stmt->bind_param("i", $candidate_id);
            $stmt->execute();
            $stmt->close();

            $voteStmt = $conn->prepare("INSERT INTO votes (voter_id, position, organization, candidate_id, vote_timestamp) VALUES (?, ?, ?, ?, ?)");
            $voteStmt->bind_param("issis", $student_id, $position, $organization, $candidate_id, $timestamp);
            $voteStmt->execute();
            $voteStmt->close();
        }
    }

    // Process SCP votes
    if (!empty($_POST['scp_candidate_id'])) {
        foreach ($_POST['scp_candidate_id'] as $position => $candidate_id) {
            $organization = 'SCP'; // Add organization for SCP
    
            // Insert the vote record
            $stmt = $conn->prepare("INSERT INTO votes (voter_id, position, organization, candidate_id, vote_timestamp) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issis", $student_id, $position, $organization, $candidate_id, $timestamp);
            $stmt->execute();
            $stmt->close();
    
            // **Update the candidate's vote count**
            $update_stmt = $conn->prepare("UPDATE candidates SET votes = votes + 1 WHERE id = ?");
            $update_stmt->bind_param("i", $candidate_id);
            $update_stmt->execute();
            $update_stmt->close();
        }
    }

    // Process Senator votes
    if (!empty($_POST['senator_ids'])) {
        foreach ($_POST['senator_ids'] as $senator_id) {
            $stmt = $conn->prepare("UPDATE candidates SET votes = votes + 1 WHERE id = ?");
            $stmt->bind_param("i", $senator_id);
            $stmt->execute();
            $stmt->close();

            $voteStmt = $conn->prepare("INSERT INTO votes (voter_id, position, candidate_id, vote_timestamp) VALUES (?, ?, ?, ?)");
            $position = "Senator"; // Fixed position for senators
            $voteStmt->bind_param("isis", $student_id, $position, $senator_id, $timestamp);
            $voteStmt->execute();
            $voteStmt->close();
        }
    }

    // Mark the voter as having voted
    $updateVoterStmt = $conn->prepare("UPDATE voters SET has_voted = 1 WHERE id = ?");
    $updateVoterStmt->bind_param("i", $student_id);
    $updateVoterStmt->execute();
    $updateVoterStmt->close();

    // Commit transaction
    $conn->commit();

    // Set a session variable for first-time voting success message
    $_SESSION['first_time_voted'] = true;

    echo json_encode(['success' => true, 'message' => '✅ Vote cast successfully!']);
    exit();
} catch (Exception $e) {
    $conn->rollback(); // Rollback if an error occurs
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
    exit();
}

?>
