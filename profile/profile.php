
<?php

// Include session functions
require_once "../includes/session.php";
confirm_logged_in();

// Include database and classes
require_once "../dbcon.php";
require_once "../classes/User.php";
require_once "../classes/Post.php";
require_once "../classes/Course.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create objects
$userObject = new User($dbCon);
$postObject = new Post($dbCon);
$courseObject = new Course($dbCon);

// Logged in user
$userID = (int) $_SESSION['userID'];

// Profile being viewed
$profileUserID = $userID;

if (isset($_GET['userID'])) {
    $profileUserID = filter_var(
        $_GET['userID'],
        FILTER_VALIDATE_INT
    );

    if (!$profileUserID || $profileUserID < 1) {
        http_response_code(400);
        exit("Invalid user ID.");
    }
}

// Check if this is your own profile
$isOwnProfile = ($profileUserID === $userID);

// Get profile information
$currentUser = $userObject->getUserById($profileUserID);

if (!$currentUser) {
    http_response_code(404);
    exit("User not found.");
}

// Update completed courses for this user
$courseObject->updateCompletedCourses($profileUserID);

// Get completed courses
$completedCourses = $courseObject->getCompletedCourses($profileUserID);

// Handle follow and unfollow
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid CSRF token.");
    }

    if ($isOwnProfile) {
        http_response_code(403);
        exit("You cannot follow yourself.");
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'follow') {
        $userObject->followUser($userID, $profileUserID);
    } elseif ($action === 'unfollow') {
        $userObject->unfollowUser($userID, $profileUserID);
    } else {
        http_response_code(400);
        exit("Invalid action.");
    }

    header(
        "Location: profile.php?userID=" . $profileUserID
    );
    exit();
}

// Check follow status
$isFollowing = false;

if (!$isOwnProfile) {
    $isFollowing = $userObject->isFollowing(
        $userID,
        $profileUserID
    );
}

// Get posts
$allPosts = $postObject->getAllPosts();

// Get only posts belonging to this profile
$myPosts = [];

foreach ($allPosts as $post) {

    if ((int) $post['userID'] === $profileUserID) {
        $myPosts[$post['postID']] = $post;
    }
}

// Escape output safely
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

    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="profile-page">

    <main class="profile-container">

        <header class="profile-header">

            <a href="../index.php" class="profile-logo">
                LUBI.
            </a>

            <a href="../index.php" class="profile-back">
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
                        strtoupper(
                            substr($currentUser['username'], 0, 1)
                        )
                    );
                    ?>
                </div>

                <div>

                    <h2>
                        <?php
                        echo profileText($currentUser['username']);
                        ?>
                    </h2>

                    <span class="profile-role">
                        <?php
                        echo profileText(
                            ucfirst($currentUser['userType'])
                        );
                        ?>
                    </span>

                </div>

            </div>

            <div class="profile-details">

                <?php if ($isOwnProfile): ?>

                    <div class="profile-detail">
                        <span>Email Address</span>
                        <p>
                            <?php
                            echo profileText($currentUser['email']);
                            ?>
                        </p>
                    </div>

                <?php endif; ?>

                <div class="profile-detail">
                    <span>City</span>
                    <p>
                        <?php
                        echo profileText(
                            $currentUser['city'] ?: 'Not added yet'
                        );
                        ?>
                    </p>
                </div>

                <div class="profile-detail profile-bio">
                    <span>About Me</span>
                    <p>
                        <?php
                        echo nl2br(
                            profileText(
                                $currentUser['bio'] ?: 'No bio added yet.'
                            )
                        );
                        ?>
                    </p>
                </div>

            </div>

            <div class="profile-actions">

                <?php if ($isOwnProfile): ?>

                    <a
                        href="editProfile.php"
                        class="profile-button"
                    >
                        Edit Profile
                    </a>

                    <a
                        href="../courses/myCourses.php"
                        class="profile-button-secondary"
                    >
                        My Courses
                    </a>

                <?php else: ?>

                    <form method="POST" action="">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo profileText(csrf_token()); ?>"
                        >

                        <?php if ($isFollowing): ?>

                            <input
                                type="hidden"
                                name="action"
                                value="unfollow"
                            >

                            <button
                                type="submit"
                                class="profile-button-secondary"
                            >
                                Unfollow
                            </button>

                        <?php else: ?>

                            <input
                                type="hidden"
                                name="action"
                                value="follow"
                            >

                            <button
                                type="submit"
                                class="profile-button"
                            >
                                Follow
                            </button>

                        <?php endif; ?>

                    </form>

                <?php endif; ?>

            </div>

        </section>

        <section class="profile-completed-courses">

    <div class="profile-posts-heading">

        <div>

            <p class="profile-eyebrow">
                COMPLETED LEARNING
            </p>

            <h2>
                Completed <span>Courses.</span>
            </h2>

        </div>

        <span class="profile-post-count">
            <?php echo count($completedCourses); ?> Courses
        </span>

    </div>

    <?php if (empty($completedCourses)): ?>

        <div class="profile-empty">

            <h3>No completed courses yet.</h3>

            <p>
                Completed courses will appear here after their end date.
            </p>

        </div>

    <?php else: ?>

        <div class="profile-post-grid">

            <?php foreach ($completedCourses as $course): ?>

                <article class="profile-post-card">

                    <div class="profile-post-content">

                        <span class="profile-post-category">
                            <?php echo profileText($course['categoryName']); ?>
                        </span>

                        <h3>
                            <?php echo profileText($course['title']); ?>
                        </h3>

                        <p>
                            Professional:
                            <?php echo profileText($course['professionalName']); ?>
                        </p>

                        <p>
                            Completed:
                            <?php echo profileText($course['completionDate']); ?>
                        </p>

                        <a
                            href="../courses/course.php?courseID=<?php echo (int) $course['courseID']; ?>"
                            class="profile-view-post"
                        >
                            View Course
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

        <section class="profile-posts-section">

            <div class="profile-posts-heading">

                <div>

                    <p class="profile-eyebrow">
                        <?php
                        echo $isOwnProfile
                            ? 'MY CREATIONS'
                            : 'USER CREATIONS';
                        ?>
                    </p>

                    <h2>
                        <?php if ($isOwnProfile): ?>
                            My <span>Posts.</span>
                        <?php else: ?>
                            Their <span>Posts.</span>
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

                    <?php if ($isOwnProfile): ?>

                        <p>
                            Share your first beauty creation
                            with the community.
                        </p>

                        <a
                            href="../posts/createPost.php"
                            class="profile-button"
                        >
                            Create a Post
                        </a>

                    <?php else: ?>

                        <p>
                            This user hasn't shared any posts yet.
                        </p>

                    <?php endif; ?>

                </div>

            <?php else: ?>

                <div class="profile-post-grid">

                    <?php foreach ($myPosts as $post): ?>

                        <article class="profile-post-card">

                            <a
                                href="../posts/post.php?postID=<?php echo (int) $post['postID']; ?>"
                            >

                                <?php if (!empty($post['file'])): ?>

                                    <img
                                        src="../<?php echo profileText($post['file']); ?>"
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
                                    <?php
                                    echo profileText(
                                        $post['categoryName']
                                    );
                                    ?>
                                </span>

                                <p>
                                    <?php
                                    echo profileText($post['caption']);
                                    ?>
                                </p>

                                <a
                                    href="../posts/post.php?postID=<?php echo (int) $post['postID']; ?>"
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
