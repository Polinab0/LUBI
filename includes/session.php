<?php

session_start();

function logged_in() {

    return isset($_SESSION['userID']);
}

// Protect pages that require login
function confirm_logged_in() {

    if (!logged_in()) {

        $projectRoot = str_replace(
            $_SERVER['DOCUMENT_ROOT'],
            '',
            dirname(__DIR__)
        );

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
        && hash_equals(
            $_SESSION['csrf_token'],
            $token
        );
}
