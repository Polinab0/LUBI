
<?php

// Check the user's cookie choice
if (isset($_POST['accept_cookies']) || isset($_POST['decline_cookies'])) {

    if (isset($_POST['accept_cookies'])) {
        $consent = "accepted";
    } else {
        $consent = "declined";
    }

    // Store the choice for 30 days
    setcookie("cookie_consent", $consent, [
        "expires" => time() + (86400 * 30),
        "path" => "/",
        "secure" => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    $_COOKIE['cookie_consent'] = $consent;
}

// Check whether optional cookies are accepted
function cookiesAccepted() {
    return isset($_COOKIE['cookie_consent']) &&
           $_COOKIE['cookie_consent'] === "accepted";
}

// Check whether the user has made a choice
function cookieChoiceMade() {
    return isset($_COOKIE['cookie_consent']) &&
           in_array($_COOKIE['cookie_consent'], ["accepted", "declined"], true);
}
