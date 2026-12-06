
<?php

// Include the session functions
require_once "includes/session.php";

// Check if the user is logged in
confirm_logged_in();

// Include the database connection and classes
require_once "dbcon.php";
require_once "classes/User.php";
require_once "classes/Post.php";

// Create database connection
$database = new Database();
$dbCon = $database->connect();

// Create objects
$userObject = new User($dbCon);
$postObject = new Post($dbCon);

// Get the logged in user ID
$userID = (int) $_SESSION['userID'];

// Get the profile ID from the URL
$profileID = filter_input(
    INPUT_GET,
    'userID',
    FILTER_VALIDATE_INT
);

// Default to the logged in user's profile
if (!$profileID) {
    $profileID = $userID;
}

// Check if this is the user's own profile
$isOwnProfile = ($profileID === $userID);

// Get profile information
$currentUser = $userObject->getUserById($profileID);

if (!$currentUser) {
    http_response_code(404);
    die("User not found.");
}

// Handle Follow and Unfollow
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if ($isOwnProfile) {
        die("You cannot follow yourself.");
    }

    if (isset($_POST['followUser'])) {
        $userObject->followUser($userID, $profileID);
    }

    if (isset($_POST['unfollowUser'])) {
        $userObject->unfollowUser($userID, $profileID);
    }

    header("Location: profile.php?userID=" . $profileID);
    exit();
}

// Check if logged in user follows this profile
$isFollowing = false;

if (!$isOwnProfile) {
    $isFollowing = $userObject->isFollowing(
        $userID,
        $profileID
    );
}

// Get all posts
$allPosts = $postObject->getAllPosts();

// Get only this profile's posts
$myPosts = [];

foreach ($allPosts as $post) {
    if ((int) $post['userID'] === (int) $profileID) {
        $myPosts[$post['postID']] = $post;
    }
}

// Safely display text
function profileText($value) {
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

    <title>LUBI - Profile</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="profile-page">

    <main class="profile-container">

        <header class="profile-header">

            <a href="index.php" class="profile-logo">
                LUBI.
            </a>

            <a href="index.php" class="profile-back">
                Back to Feed
            </a>

        </header>

        <section class="profile-intro">

            <p class="profile-eyebrow">
                MY LUBI SPACE
            </p>

            <h1>
                <?php if ($isOwnProfile): ?>
                    My <span>Profile.</span>
                <?php else: ?>
                    User <span>Profile.</span>
                <?php endif; ?>
            </h1>

            <p>
                Your beauty journey, your community, your creativity.
            </p>

        </section>

        <section class="profile-card">

            <div class="profile-card-top">

                <div class="profile-avatar">
                    <?php
                    echo profileText(
                        strtoupper(substr($currentUser['username'], 0, 1))
                    );
                    ?>
                </div>

                <div>
                    <h2>
                        <?php echo profileText($currentUser['username']); ?>
                    </h2>

                    <span class="profile-role">
                        <?php echo profileText(
                            ucfirst($currentUser['userType'])
                        ); ?>
                    </span>
                </div>

            </div>

            <div class="profile-details">

                <?php if ($isOwnProfile): ?>

                    <div class="profile-detail">
                        <span>Email Address</span>
                        <p>
                            <?php echo profileText($currentUser['email']); ?>
                        </p>
                    </div>

                <?php endif; ?>

                <div class="profile-detail">
                    <span>City</span>
                    <p>
                        <?php echo profileText(
                            $currentUser['city'] ?: 'Not added yet'
                        ); ?>
                    </p>
                </div>

                <div class="profile-detail profile-bio">
                    <span>About Me</span>
                    <p>
                        <?php echo nl2br(profileText(
                            $currentUser['bio'] ?: 'No bio added yet.'
                        )); ?>
                    </p>
                </div>

            </div>

            <div class="profile-actions">

                <?php if ($isOwnProfile): ?>

                    <a href="editProfile.php" class="profile-button">
                        Edit Profile
                    </a>

                    <a href="courses/myCourses.php"
                       class="profile-button-secondary">
                        My Courses
                    </a>

                <?php else: ?>

                    <form
                        action="profile.php?userID=<?php echo (int) $profileID; ?>"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo profileText(csrf_token()); ?>"
                        >

                        <?php if ($isFollowing): ?>

                            <button
                                type="submit"
                                name="unfollowUser"
                                class="profile-button-secondary"
                            >
                                Unfollow
                            </button>

                        <?php else: ?>

                            <button
                                type="submit"
                                name="followUser"
                                class="profile-button"
                            >
                                Follow
                            </button>

                        <?php endif; ?>

                    </form>

                <?php endif; ?>

            </div>

        </section>

        <section class="profile-posts-section">

            <div class="profile-posts-heading">

                <div>
                    <p class="profile-eyebrow">
                        <?php echo $isOwnProfile
                            ? 'MY CREATIONS'
                            : 'COMMUNITY CREATIONS'; ?>
                    </p>

                    <h2>
                        <?php if ($isOwnProfile): ?>
                            My <span>Posts.</span>
                        <?php else: ?>
                            User <span>Posts.</span>
                        <?php endif; ?>
                    </h2>
                </div>

                <span class="profile-post-count">
                    <?php echo count($myPosts); ?> Posts
                </span>

            </div>

            <?php if (empty($myPosts)): ?>

                <div class="profile-empty">

                    <h3>No posts yet.</h3>

                    <p>
                        <?php if ($isOwnProfile): ?>
                            Share your first beauty creation with the community.
                        <?php else: ?>
                            This user has not shared any posts yet.
                        <?php endif; ?>
                    </p>

                    <?php if ($isOwnProfile): ?>

                        <a href="createPost.php" class="profile-button">
                            Create a Post
                        </a>

                    <?php endif; ?>

                </div>

            <?php else: ?>

                <div class="profile-post-grid">

                    <?php foreach ($myPosts as $post): ?>

                        <article class="profile-post-card">

                            <a href="post.php?postID=<?php echo (int) $post['postID']; ?>">

                                <?php if (!empty($post['file'])): ?>

                                    <img
                                        src="<?php echo profileText($post['file']); ?>"
                                        alt="Post image"
                                        class="profile-post-image"
                                    >

                                <?php else: ?>

                                    <div class="profile-post-placeholder">
                                        LUBI.
                                    </div>

                                <?php endif; ?>

                            </a>

                            <div class="profile-post-content">

                                <span class="profile-post-category">
                                    <?php echo profileText($post['categoryName']); ?>
                                </span>

                                <p>
                                    <?php echo profileText($post['caption']); ?>
                                </p>

                                <a
                                    href="post.php?postID=<?php echo (int) $post['postID']; ?>"
                                    class="profile-view-post"
                                >
                                    View Post
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>
