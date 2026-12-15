<?php

// Include session functions
require_once '../includes/session.php';

// Check if the user is logged in
if (!isset($_SESSION['userID'])) {
    header("Location: ../auth/login.php");
    exit();
}

confirm_logged_in();

// Only admins can access this page
if (!isset($_SESSION['userType']) || $_SESSION['userType'] !== 'admin') {
    http_response_code(403);
    echo "Access denied. Admins only.";
    exit();
}

// Include database and classes
require_once '../dbcon.php';
require_once '../classes/Post.php';
require_once '../classes/User.php';
require_once '../classes/Course.php';
require_once '../classes/Report.php';
require_once '../classes/Settings.php';

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create objects
$postObject = new Post($dbCon);
$userObject = new User($dbCon);
$courseObject = new Course($dbCon);
$reportObject = new Report($dbCon);

$settingsObject = new Settings($dbCon);
$settings = $settingsObject->getSettings();

$courses = $courseObject->getAllCourses();

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // Update website settings
    if (isset($_POST['updateSettings'])) {
        $description = trim($_POST['description'] ?? '');
        $rules = trim($_POST['rules'] ?? '');
        $contactEmail = trim($_POST['contactEmail'] ?? '');
        $accentColor = $_POST['accentColor'] ?? '';

        if ($description === '' || $rules === '' ||
            strlen($description) > 10000 || strlen($rules) > 10000 ||
            strlen($contactEmail) > 100 ||
            !filter_var($contactEmail, FILTER_VALIDATE_EMAIL) ||
            !preg_match('/^#[0-9a-fA-F]{6}$/D', $accentColor)) {
            die("Invalid website settings.");
        }

        if (!$settingsObject->updateSettings($description, $rules, $contactEmail, $accentColor)) {
            die("Could not update website settings.");
        }
    }

    // Feature or unfeature a post
    if (isset($_POST['featurePost']) || isset($_POST['unfeaturePost'])) {
        $postID = filter_input(INPUT_POST, 'postID', FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);

        if (!$postID || !$postObject->getPostById($postID)) {
            die("Invalid post ID.");
        }

        $isFeatured = isset($_POST['featurePost']) ? 1 : 0;

        if (!$postObject->setFeatured($postID, $isFeatured)) {
            die("Could not update featured status.");
        }
    }

    // Update a post caption as an administrator
    if (isset($_POST['adminUpdatePost'])) {
        $postID = filter_input(INPUT_POST, 'postID', FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        if (!$postID || !$postObject->getPostById($postID)) {
            die("Invalid post ID.");
        }
        if (!isset($_POST['caption']) || !is_string($_POST['caption'])) {
            die("Invalid caption.");
        }
        $caption = trim($_POST['caption']);
        if ($caption === '' || mb_strlen($caption) > 255) {
            die("Caption must contain 1 to 255 characters.");
        }
        if (!$postObject->adminUpdatePost($postID, $caption)) {
            die("Could not update post.");
        }
    }

    // Delete a post
    if (isset($_POST['deletePost'])) {

        $postID = filter_input(
            INPUT_POST,
            'postID',
            FILTER_VALIDATE_INT
        );

        if (!$postID) {
            die("Invalid post ID.");
        }

        if (!$postObject->deletePost($postID)) {
            die("Could not delete the post.");
        }
    }

    // Delete a course
    if (isset($_POST['deleteCourse'])) {

        $courseID = filter_input(
            INPUT_POST,
            'courseID',
            FILTER_VALIDATE_INT
        );

        if (!$courseID) {
            die("Invalid course ID.");
        }

        $courseObject->deleteCourse($courseID);
    }

    // Update a community user's profile
    if (isset($_POST['adminUpdateProfile'])) {
        $userID = filter_input(INPUT_POST, 'userID', FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        $target = $userID ? $userObject->getUserById($userID) : false;

        if (!$target || $target['userType'] === 'admin') {
            die("Invalid user or protected admin account.");
        }

        foreach (['username', 'email', 'city', 'bio'] as $field) {
            if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
                die("Invalid profile information.");
            }
        }

        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $city = trim($_POST['city']);
        $bio = trim($_POST['bio']);

        if ($username === '' || strlen($username) > 80 ||
            strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($city) > 100 || strlen($bio) > 500) {
            die("Invalid profile information.");
        }

        // Check that the email is not used by another account
        $query = $dbCon->prepare(
            "SELECT userID FROM user WHERE email = :email AND userID != :userID"
        );
        $query->execute([':email' => $email, ':userID' => $userID]);
        if ($query->fetch()) {
            die("Email is already in use.");
        }

        try {
            if (!$userObject->updateProfile($userID, $username, $email, $city, $bio)) {
                die("Could not update profile.");
            }
        } catch (PDOException $error) {
            die("Could not update profile.");
        }
    }

    // Block or unblock a user
    if (isset($_POST['blockUser']) || isset($_POST['unblockUser'])) {

        $userID = filter_input(
            INPUT_POST,
            'userID',
            FILTER_VALIDATE_INT
        );

        if (!$userID) {
            die("Invalid user ID.");
        }

        // Admin cannot block themselves
        if ($userID == $_SESSION['userID']) {
            die("You cannot block yourself.");
        }

        $isBlocked = isset($_POST['blockUser']) ? 1 : 0;

        $userObject->setBlockedStatus($userID, $isBlocked);
    }

    // Update a report status
    if (isset($_POST['updateReport'])) {

        $reportID = filter_input(
            INPUT_POST,
            'reportID',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? '';

        if (!$reportID) {
            die("Invalid report ID.");
        }

        if (!$reportObject->updateStatus($reportID, $status)) {
            die("Could not update report status.");
        }
    }

    header("Location: admin.php");
    exit();
}

// Get all posts
$posts = $postObject->getAllPosts();

// Count unique posts
$totalPosts = count(
    array_unique(array_column($posts, 'postID'))
);

// Count courses
$totalCourses = count($courses);

// Count users
$totalUsers = $userObject->countUsers();

// Get all users
$users = $userObject->getAllUsers();

// Get the profile selected for editing
$editUser = false;
if (isset($_GET['editUser'])) {
    $editUserID = filter_input(INPUT_GET, 'editUser', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]);
    $editUser = $editUserID ? $userObject->getUserById($editUserID) : false;
    if (!$editUser || $editUser['userType'] === 'admin') {
        die("Invalid user or protected admin account.");
    }
}

// Get the post selected for editing
$editPost = false;
if (isset($_GET['editPost'])) {
    $editPostID = filter_input(INPUT_GET, 'editPost', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]);
    $editPost = $editPostID ? $postObject->getPostById($editPostID) : false;
    if (!$editPost) {
        die("Invalid post ID.");
    }
}

// Get all reports
$reports = $reportObject->getReports();

// Count pending reports
$pendingReports = 0;

foreach ($reports as $report) {
    if ($report['status'] === 'Pending') {
        $pendingReports++;
    }
}

// Get search and role filters
$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? '';

// Only allow known roles
if (!in_array($role, ['', 'learner', 'professional', 'admin'], true)) {
    $role = '';
}

// Filter users
$filteredUsers = [];

foreach ($users as $user) {

    // Search by username or email
    $matchesSearch = (
        $search === '' ||
        stripos($user['username'], $search) !== false ||
        stripos($user['email'], $search) !== false
    );

    // Filter by role
    $matchesRole = (
        $role === '' ||
        $user['userType'] === $role
    );

    if ($matchesSearch && $matchesRole) {
        $filteredUsers[] = $user;
    }
}

// Escape output safely
function adminText($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LUBI Admin Panel</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>
        .admin-user-search {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
            margin: 20px 0;
        }

        .admin-user-search input,
        .admin-user-search select {
            padding: 12px;
            border: 1px solid #d8dbd2;
            background: white;
            color: #252820;
            font-size: 14px;
        }

        .admin-user-search input {
            flex: 2;
            min-width: 200px;
        }

        .admin-user-search select {
            flex: 1;
            min-width: 150px;
        }

        .admin-user-search button {
            cursor: pointer;
        }

        .admin-filter-count {
            color: #74776e;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .admin-report-status {
            padding: 7px 10px;
            background: #e9eddf;
            display: inline-block;
            font-size: 13px;
        }

        .admin-report-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .admin-report-form select {
            padding: 9px;
            border: 1px solid #d8dbd2;
            background: white;
            font: inherit;
            font-size: 13px;
        }

        .admin-report-reason {
            max-width: 250px;
            overflow-wrap: anywhere;
        }
    
        /* Mobile admin dashboard */
        @media (max-width: 760px) {
            .admin-page { width: 100%; max-width: 100%; box-sizing: border-box; padding: 0 16px; margin: 28px auto 50px; min-width: 0; }
            .admin-heading { margin-bottom: 24px; }
            .admin-heading h1 { font-size: clamp(32px, 10vw, 45px); line-height: 1.15; overflow-wrap: anywhere; }
            .admin-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .admin-stat-card { min-width: 0; padding: 16px; overflow-wrap: anywhere; }
            .admin-stat-card strong { font-size: 28px; }
            .admin-section { min-width: 0; max-width: 100%; box-sizing: border-box; padding: 16px; margin-bottom: 24px; }
            .admin-section h2 { font-size: 26px; overflow-wrap: anywhere; }
            .admin-section form { min-width: 0; }
            .admin-section input:not([type="hidden"]), .admin-section textarea, .admin-section select { max-width: 100%; min-width: 0; box-sizing: border-box; font-size: 16px; }
            .admin-section textarea, .admin-section input:not([type="hidden"]):not([type="color"]) { width: 100%; padding: 12px; }
            .admin-section input[type="color"] { min-height: 44px; }
            .admin-user-search { flex-direction: column; align-items: stretch; gap: 10px; }
            .admin-user-search input, .admin-user-search select, .admin-user-search button, .admin-user-search a { width: 100%; min-width: 0; box-sizing: border-box; }
            .admin-table-wrapper { display: block; width: 100%; max-width: 100%; overflow-x: auto; }
            .admin-table { min-width: 650px; }
            .admin-table th, .admin-table td { padding: 12px; overflow-wrap: anywhere; }
            .admin-actions, .admin-report-form { display: flex; flex-wrap: wrap; gap: 8px; }
            .admin-actions form { display: flex; flex-wrap: wrap; gap: 8px; }
            .admin-btn { min-height: 44px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-align: center; white-space: normal; }
            .admin-footer { display: flex; flex-wrap: wrap; gap: 16px; }
        }
        @media (max-width: 350px) {
            .admin-stats { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>

    <!-- Header -->
    <header class="header">

        <a href="../index.php" class="wordmark">
            LUBI<span class="wordmark-dot">.</span>
        </a>

        <nav class="main-nav">
            <a href="../index.php">Home</a>
            <a href="admin.php">Admin Panel</a>
        </nav>

        <div class="header-right">
            <a href="../auth/logout.php" class="button-dark">
                Logout
            </a>
        </div>

    </header>

    <main class="page-container admin-page">

        <!-- Page heading -->
        <div class="admin-heading">

            <span class="eyebrow">
                LUBI / ADMINISTRATION
            </span>

            <h1>
                Admin <span class="serif">Dashboard.</span>
            </h1>

            <p>
                Manage users, posts, courses and community reports.
            </p>

        </div>

        <!-- Dashboard statistics -->
        <div class="admin-stats">

            <div class="admin-stat-card">
                <span>Total Users</span>
                <strong>
                    <?php echo adminText($totalUsers); ?>
                </strong>
            </div>

            <div class="admin-stat-card">
                <span>Total Posts</span>
                <strong>
                    <?php echo adminText($totalPosts); ?>
                </strong>
            </div>

            <div class="admin-stat-card">
                <span>Total Courses</span>
                <strong>
                    <?php echo adminText($totalCourses); ?>
                </strong>
            </div>

            <div class="admin-stat-card">
                <span>Pending Reports</span>
                <strong>
                    <?php echo (int) $pendingReports; ?>
                </strong>
            </div>

        </div>

        <!-- Website settings -->
        <section class="admin-section">
            <h2>Website <span class="serif">Settings.</span></h2>
            <form method="POST" action="admin.php" style="display:grid;gap:12px;max-width:700px;">
                <input type="hidden" name="csrf_token" value="<?php echo adminText(csrf_token()); ?>">
                <label for="description">Website description</label>
                <textarea id="description" name="description" rows="4" maxlength="10000" required><?php echo adminText($settings['description']); ?></textarea>
                <label for="rules">Rules and regulations</label>
                <textarea id="rules" name="rules" rows="4" maxlength="10000" required><?php echo adminText($settings['rules']); ?></textarea>
                <label for="contactEmail">Contact email</label>
                <input type="email" id="contactEmail" name="contactEmail" maxlength="100" required value="<?php echo adminText($settings['contactEmail']); ?>">
                <label for="accentColor">Website accent colour</label>
                <input type="color" id="accentColor" name="accentColor" value="<?php echo adminText($settings['accentColor']); ?>">
                <button type="submit" name="updateSettings" class="admin-btn admin-btn-secondary">Save settings</button>
            </form>
        </section>

        <!-- Users section -->
        <section class="admin-section">

            <h2>
                Manage <span class="serif">Users.</span>
            </h2>

            <?php if ($editUser): ?>
                <div id="edit-profile">
                    <h3>Edit profile: <?php echo adminText($editUser['username']); ?></h3>
                    <form method="POST" action="admin.php" style="display:grid;gap:12px;max-width:700px;margin:20px 0;">
                        <input type="hidden" name="csrf_token" value="<?php echo adminText(csrf_token()); ?>">
                        <input type="hidden" name="userID" value="<?php echo (int) $editUser['userID']; ?>">
                        <label for="editUsername">Username</label>
                        <input id="editUsername" name="username" maxlength="80" required value="<?php echo adminText($editUser['username']); ?>">
                        <label for="editEmail">Email</label>
                        <input type="email" id="editEmail" name="email" maxlength="100" required value="<?php echo adminText($editUser['email']); ?>">
                        <label for="editCity">City</label>
                        <input id="editCity" name="city" maxlength="100" value="<?php echo adminText($editUser['city']); ?>">
                        <label for="editBio">Biography</label>
                        <textarea id="editBio" name="bio" rows="4" maxlength="500"><?php echo adminText($editUser['bio']); ?></textarea>
                        <button type="submit" name="adminUpdateProfile" class="admin-btn admin-btn-secondary">Save profile</button>
                        <a href="admin.php" class="admin-btn admin-btn-secondary">Cancel</a>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Search and filter users -->
            <form method="GET" action="admin.php" class="admin-user-search">

                <input
                    type="search"
                    name="search"
                    placeholder="Search username or email"
                    aria-label="Search users"
                    value="<?php echo adminText($search); ?>"
                >

                <select name="role" aria-label="Filter users by role">

                    <option value="">All Users</option>

                    <option value="learner"
                        <?php if ($role === 'learner') echo 'selected'; ?>>
                        Learner
                    </option>

                    <option value="professional"
                        <?php if ($role === 'professional') echo 'selected'; ?>>
                        Professional
                    </option>

                    <option value="admin"
                        <?php if ($role === 'admin') echo 'selected'; ?>>
                        Admin
                    </option>

                </select>

                <button type="submit" class="admin-btn admin-btn-secondary">
                    Search
                </button>

                <a href="admin.php" class="admin-btn admin-btn-secondary">
                    Reset
                </a>

            </form>

            <p class="admin-filter-count">
                <?php echo count($filteredUsers); ?> user(s) found
            </p>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>User Type</th>
                            <th>City</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($filteredUsers as $user): ?>

                            <tr>

                                <td>
                                    <?php echo adminText($user['userID']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($user['username']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($user['email']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($user['userType']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($user['city']); ?>
                                </td>

                                <td>

                                    <div class="admin-actions">

                                        <?php if ($user['userType'] !== 'admin'): ?>
                                            <a href="admin.php?editUser=<?php echo (int) $user['userID']; ?>#edit-profile" class="admin-btn admin-btn-secondary">Edit Profile</a>
                                        <?php endif; ?>

                                        <?php if ($user['userType'] === 'admin'): ?>

                                            <span>Admin</span>

                                        <?php else: ?>

                                            <form action="admin.php" method="POST">

                                                <input
                                                    type="hidden"
                                                    name="userID"
                                                    value="<?php echo adminText($user['userID']); ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo adminText(csrf_token()); ?>"
                                                >

                                                <?php if ($user['isBlocked'] == 1): ?>

                                                    <button
                                                        type="submit"
                                                        name="unblockUser"
                                                        class="admin-btn admin-btn-secondary"
                                                    >
                                                        Unblock
                                                    </button>

                                                <?php else: ?>

                                                    <button
                                                        type="submit"
                                                        name="blockUser"
                                                        class="admin-btn admin-btn-danger"
                                                    >
                                                        Block
                                                    </button>

                                                <?php endif; ?>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($filteredUsers)): ?>

                            <tr>
                                <td colspan="6">
                                    No matching users found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Posts section -->
        <section class="admin-section">

            <h2>
                Manage <span class="serif">Posts.</span>
            </h2>

            <?php if ($editPost): ?>
                <div id="edit-post">
                    <h3>Edit post: <?php echo adminText($editPost['username']); ?></h3>
                    <form method="POST" action="admin.php" style="display:grid;gap:12px;max-width:700px;margin:20px 0;">
                        <input type="hidden" name="csrf_token" value="<?php echo adminText(csrf_token()); ?>">
                        <input type="hidden" name="postID" value="<?php echo (int) $editPost['postID']; ?>">
                        <label for="editCaption">Caption</label>
                        <textarea id="editCaption" name="caption" rows="4" maxlength="255" required><?php echo adminText($editPost['caption']); ?></textarea>
                        <button type="submit" name="adminUpdatePost" class="admin-btn admin-btn-secondary">Save post</button>
                        <a href="admin.php" class="admin-btn admin-btn-secondary">Cancel</a>
                    </form>
                </div>
            <?php endif; ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Post ID</th>
                            <th>Username</th>
                            <th>Category</th>
                            <th>Caption</th>
                            <th>Featured</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($posts as $post): ?>

                            <tr>

                                <td>
                                    <?php echo adminText($post['postID']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($post['username']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($post['categoryName']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($post['caption']); ?>
                                </td>

                                <td>
                                    <?php echo !empty($post['isFeatured']) ? 'Featured' : 'Not featured'; ?>
                                </td>

                                <td>

                                    <div class="admin-actions">

                                        <a
                                            href="../posts/post.php?postID=<?php echo (int) $post['postID']; ?>"
                                            class="admin-btn admin-btn-secondary"
                                        >
                                            View Post
                                        </a>

                                        <a href="admin.php?editPost=<?php echo (int) $post['postID']; ?>#edit-post" class="admin-btn admin-btn-secondary">Edit Post</a>

                                        <form action="admin.php" method="POST">

                                            <input
                                                type="hidden"
                                                name="postID"
                                                value="<?php echo (int) $post['postID']; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo adminText(csrf_token()); ?>"
                                            >

                                            <?php if (!empty($post['isFeatured'])): ?>
                                                <button type="submit" name="unfeaturePost" class="admin-btn admin-btn-secondary">
                                                    Unfeature
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" name="featurePost" class="admin-btn admin-btn-secondary">
                                                    Feature
                                                </button>
                                            <?php endif; ?>

                                            <button
                                                type="submit"
                                                name="deletePost"
                                                class="admin-btn admin-btn-danger"
                                                onclick="return confirm('Are you sure you want to delete this post?');"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Courses section -->
        <section class="admin-section">

            <h2>
                Manage <span class="serif">Courses.</span>
            </h2>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Course ID</th>
                            <th>Title</th>
                            <th>Professional</th>
                            <th>Category</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($courses as $course): ?>

                            <tr>

                                <td>
                                    <?php echo adminText($course['courseID']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($course['title']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($course['professionalName']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($course['categoryName']); ?>
                                </td>

                                <td>
                                    <?php echo adminText($course['createdAt']); ?>
                                </td>

                                <td>

                                    <div class="admin-actions">

                                        <a
                                        href="../courses/course.php?courseID=<?php echo (int) $course['courseID']; ?>"
                                            class="admin-btn admin-btn-secondary"
                                        >
                                            View Course
                                        </a>

                                        <form action="admin.php" method="POST">

                                            <input
                                                type="hidden"
                                                name="courseID"
                                                value="<?php echo (int) $course['courseID']; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo adminText(csrf_token()); ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="deleteCourse"
                                                class="admin-btn admin-btn-danger"
                                                onclick="return confirm('Are you sure you want to delete this course?');"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Reports section -->
        <section class="admin-section">

            <h2>
                Reported <span class="serif">Posts.</span>
            </h2>

            <p class="admin-filter-count">
                <?php echo count($reports); ?> total report(s),
                <?php echo (int) $pendingReports; ?> pending
            </p>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Report ID</th>
                            <th>Post ID</th>
                            <th>Reported By</th>
                            <th>Reason</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($reports)): ?>

                            <tr>
                                <td colspan="7">
                                    No reports have been submitted yet.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($reports as $report): ?>

                                <tr>

                                    <td>
                                        <?php echo (int) $report['reportID']; ?>
                                    </td>

                                    <td>
                                        <?php echo (int) $report['postID']; ?>
                                    </td>

                                    <td>
                                        <?php echo adminText($report['username']); ?>
                                    </td>

                                    <td class="admin-report-reason">
                                        <?php echo adminText($report['reason']); ?>
                                    </td>

                                    <td>
                                        <?php echo adminText($report['createdAt']); ?>
                                    </td>

                                    <td>
                                        <span class="admin-report-status">
                                            <?php echo adminText($report['status']); ?>
                                        </span>
                                    </td>

                                    <td>

                                        <div class="admin-actions">

                                            <a
                                                href="../posts/post.php?postID=<?php echo (int) $report['postID']; ?>"
                                                class="admin-btn admin-btn-secondary"
                                            >
                                                View Post
                                            </a>

                                            <form
                                                action="admin.php"
                                                method="POST"
                                                class="admin-report-form"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="reportID"
                                                    value="<?php echo (int) $report['reportID']; ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo adminText(csrf_token()); ?>"
                                                >

                                                <select name="status" aria-label="Report status">

                                                    <option value="Pending"
                                                        <?php if ($report['status'] === 'Pending') echo 'selected'; ?>>
                                                        Pending
                                                    </option>

                                                    <option value="Reviewed"
                                                        <?php if ($report['status'] === 'Reviewed') echo 'selected'; ?>>
                                                        Reviewed
                                                    </option>

                                                    <option value="Dismissed"
                                                        <?php if ($report['status'] === 'Dismissed') echo 'selected'; ?>>
                                                        Dismissed
                                                    </option>

                                                </select>

                                                <button
                                                    type="submit"
                                                    name="updateReport"
                                                    class="admin-btn admin-btn-secondary"
                                                >
                                                    Update
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Footer -->
        <div class="admin-footer">

            <a href="../index.php">
                Back to Home
            </a>

            <a href="../auth/logout.php">
                Logout
            </a>

        </div>

    </main>

</body>

</html>
