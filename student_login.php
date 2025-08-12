<?php
session_start();

include 'db.php';

require 'google-config.php';

$googleLoginUrl = $client->createAuthUrl(); // Generates Google login link

$error = ""; // Initialize error message

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = $conn->prepare("SELECT id, password FROM voters WHERE email = ?");
    $query->bind_param("s", $email);
    $query->execute();
    $result = $query->get_result();
    $student = $result->fetch_assoc();

    if ($student && password_verify($password, $student['password'])) {
        $_SESSION['student'] = $student['id']; // Assuming 'id' is the primary key
        session_write_close();
        header("Location: vote.php");
        exit();
    } else {
        $error = "Invalid Email or Password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CHCC e-Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="icon" href="image/CHCCI_Logo.png" type="image/png">
    
    <style>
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
            height: 100vh;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
        }

        .login-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0px 5px 20px rgba(0, 0, 0, 0.3);
            width: 380px;
            text-align: center;
            position: relative;
        }

        .login-container .vote-icon {
            font-size: 50px;
            color: #1e3c72;
            margin-bottom: 10px;
        }

        h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 22px;
        }

        .input-group {
            margin-bottom: 18px;
            text-align: left;
        }

        label {
            font-size: 14px;
            font-weight: bold;
            color: #555;
            display: block;
            margin-bottom: 5px;
        }

        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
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

        .error {
            color: red;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .footer {
            margin-top: 15px;
            font-size: 12px;
            color: #666;
        }

        a:active img {
            transform: scale(0.95); /* Slightly reduces the size to simulate sinking */
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3); /* Adds a subtle shadow for depth */
        }
    </style>
</head>
<body>

    <div class="login-container">
    <marquee scrollamount="2" style="background-color: ; color:red;">CHCC ELECTION IS ONGOING...| NEED ASSISTANCE? WE'RE HERE TO HELP! <a href="https://www.facebook.com/ConcepcionHolyCrossCollege">contact us</a>...</marquee>
        <i class="fas fa-vote-yea vote-icon"></i> <!-- FontAwesome Voting Icon -->
        <h2>e-Voting System Student Login</h2>
        <?php if (!empty($error)): ?> 
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <?php
            if (isset($_SESSION['google_error'])) {
                echo "<div style='color: red;'>" . $_SESSION['google_error'] . "</div>";
                unset($_SESSION['google_error']); // Clear the error after displaying it
            }
        ?>

        <!-- Add Google Login Button -->
        <div class="input-group" style="display: flex; justify-content: center;">
            <a href="<?= $googleLoginUrl ?>" 
            style="display: inline-block; text-align: center;">
                <img src="image/google-signin-button.png" 
                    alt="Sign in with Google" 
                    style="width: 80%; max-width: 300px; cursor: pointer; border-radius: 5px; 
                            transition: transform 0.1s ease;">
            </a>
        </div>
        
        <form method="POST">
            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" placeholder="Enter Email" required>
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="Enter Password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        <p class="footer">© 2025 e-Voting System | CHCC MIS OFFICE</p>
    </div>

</body>
</html>
