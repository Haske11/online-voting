<?php
session_start();
require 'google-config.php';
require 'db.php'; // For database connection

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $client->setAccessToken($token);

    $google_oauth = new Google_Service_Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();

    $email = $google_account_info->email;
    $givenName = $google_account_info->given_name;
    $familyName = $google_account_info->family_name;

    // Check if the user exists in your database
    $query = $conn->prepare("SELECT id FROM voters WHERE email = ?");
    $query->bind_param("s", $email);
    $query->execute();
    $result = $query->get_result();
    $student = $result->fetch_assoc();

    if ($student) {
        // User exists → Log them in
        $_SESSION['student'] = $student['id'];
        header("Location: vote.php");
        exit();
    } else {
        // User doesn't exist → Show error or redirect to registration
        $_SESSION['google_error'] = "Google account not registered in the voting system.";
        header("Location: student_login.php");
        exit();
    }
}
?>
