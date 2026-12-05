
<?php

// Include the database connection
require_once __DIR__ . "/../dbcon.php";

// Include the User class
require_once __DIR__ . "/../classes/User.php";

// Include the session functions
require_once __DIR__ . "/../includes/session.php";

// Create the Database object
$database = new Database();

// Create the PDO connection
$dbCon = $database->connect();

// Create a User object
$userObject = new User($dbCon);

// Maximum failed login attempts
$maxAttempts = 5;

// Lockout time in seconds (5 minutes)
$lockoutTime = 300;

// Set initial login attempt values
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if (!isset($_SESSION['login_lockout_until'])) {
    $_SESSION['login_lockout_until'] = 0;
}

// Reset the attempts after the lockout expires
if (
    $_SESSION['login_lockout_until'] > 0 &&
    time() >= $_SESSION['login_lockout_until']
) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_lockout_until'] = 0;
}

// Check if the login form was submitted
if (isset($_POST['submit'])) {

    // Check the CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // Check if login is temporarily blocked
    if (time() < $_SESSION['login_lockout_until']) {

        $message = "Too many login attempts. Please try again in 5 minutes.";

    } else {

        // Get the form values
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Check if email is valid
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Email is not valid.";

        } else {

            // Try to login the user
            $foundUser = $userObject->login(
                $email,
                $password
            );

            // Check if login was successful
            if ($foundUser) {

                // Reset failed login attempts
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_lockout_until'] = 0;

                // Create a new session ID for security
                session_regenerate_id(true);

                // Clear old login information
                unset(
                    $_SESSION['userID'],
                    $_SESSION['username'],
                    $_SESSION['userType']
                );

                // Save the correct user's information
                $_SESSION['userID'] = $foundUser['userID'];
                $_SESSION['username'] = $foundUser['username'];
                $_SESSION['userType'] = $foundUser['userType'];

                // Redirect to the front page
                header("Location: ../index.php");
                exit();

            } else {

                // Increase failed login attempts
                $_SESSION['login_attempts']++;

                // Block login after too many failed attempts
                if ($_SESSION['login_attempts'] >= $maxAttempts) {

                    $_SESSION['login_lockout_until'] = time() + $lockoutTime;

                    $message = "Too many login attempts. Please try again in 5 minutes.";

                } else {

                    $message = "Wrong email or password.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LUBI - Login</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="login-page">

    <main class="login-container">

        <div class="login-card">

            <div class="login-header">
                <a href="../index.php" class="login-logo">LUBI.</a>

                <p class="login-tagline">
                    Create. Learn. Grow. In Beauty.
                </p>
            </div>

            <h1>Welcome Back</h1>

            <p class="login-description">
                Log in to continue your beauty journey.
            </p>

            <?php if (isset($message)) { ?>
                <p class="login-error" role="alert">
                    <?php
                    echo htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>
            <?php } ?>

            <form action="login.php" method="post" class="login-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
                >

                <div class="login-field">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="login-field">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" name="submit" class="login-button">
                    Log In
                </button>

            </form>

            <p class="login-register">
                Don't have an account?
                <a href="register.php">Sign Up</a>
            </p>

            <a href="../index.php" class="login-back">
                Back to Home
            </a>

        </div>

    </main>

</body>

</html>
