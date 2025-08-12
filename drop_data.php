<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php'; // Database connection file

// Start Transaction for Data Integrity
$conn->begin_transaction();

try {
    // Delete all data from votes table
    $conn->query("DELETE FROM votes");

    // Reset candidates' votes to 0
    $conn->query("UPDATE candidates SET votes = 0");

    // Reset voters' has_voted to 0
    $conn->query("UPDATE voters SET has_voted = 0");

    // Commit the changes
    $conn->commit();

    echo "<script>alert('All data has been reset successfully!'); window.location.href='admin_dashboard.php';</script>";
} catch (Exception $e) {
    // Rollback if there's an error
    $conn->rollback();

    echo "<script>alert('Failed to reset data. Error: " . $e->getMessage() . "'); window.location.href='admin_dashboard.php';</script>";
}
?>
