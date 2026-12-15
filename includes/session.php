<?php

// Temporary session debugging
if (headers_sent($file, $line)) {
    error_log("LUBI: Output started in $file on line $line");
}

session_start();

function logged_in() {

    return isset($_SESSION['userID']);
}

// Protect pages that require login
function confirm_logged_in() {

    $projectRoot = str_replace(
        $_SERVER['DOCUMENT_ROOT'],
        '',
        dirname(__DIR__)
    );

    // Redirect users who are not logged in
    if (!logged_in()) {

        header("Location: " . $projectRoot . "/auth/login.php");
        exit();
    }

    // Check if the logged in user is blocked
    require_once __DIR__ . "/../dbcon.php";

    $database = new Database();
    $dbCon = $database->connect();

    $query = $dbCon->prepare(
        "SELECT isBlocked
         FROM user
         WHERE userID = :userID"
    );

    $query->execute([
        ':userID' => $_SESSION['userID']
    ]);

    $user = $query->fetch(PDO::FETCH_ASSOC);

    // Log out users who are blocked or no longer exist
    if (!$user || (int) $user['isBlocked'] === 1) {

        session_unset();
        session_destroy();

        header("Location: " . $projectRoot . "/auth/login.php");
        exit();
    }
}

// Create a CSRF token
function csrf_token() {

    if (!isset($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// Check if the CSRF token is valid
function verify_csrf_token($token) {

    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals(
            $_SESSION['csrf_token'],
            $token
        );
}
