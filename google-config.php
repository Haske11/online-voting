<?php
require 'vendor/autoload.php';

$client = new Google_Client();
$client->setClientId('320640026400-kmdli72s8rsmk0cea35p71ku530cakgq.apps.googleusercontent.com'); // Replace with your Client ID
$client->setClientSecret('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'); // Replace with your Client Secret
$client->setRedirectUri('http://localhost/online_voting/google-callback.php'); // Change for live URLs
$client->addScope('email');
$client->addScope('profile');
?>
