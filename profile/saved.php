<?php

// Include session functions
require_once "../includes/session.php";

// Check if user is logged in
confirm_logged_in();

// Include database connection
require_once "../dbcon.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Get logged in user's ID
$userID = $_SESSION['userID'];

// Get only posts saved by this user
$query = $dbCon->prepare(
    "SELECT post.postID, post.caption, user.username,
            category.name AS categoryName, media.file
     FROM saved_post
     JOIN post ON saved_post.postID = post.postID
     JOIN user ON post.userID = user.userID
     JOIN category ON post.categoryID = category.categoryID
     LEFT JOIN media ON post.postID = media.postID
     WHERE saved_post.userID = :userID"
);

// Bind user ID safely
$query->bindValue(':userID', $userID, PDO::PARAM_INT);

// Run query
$query->execute();

// Get saved posts
$savedPosts = $query->fetchAll(PDO::FETCH_ASSOC);

// Escape output safely
function savedText($value) {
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

    <title>LUBI — Saved Posts</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/profile.css">

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


</head>

<body>

    <!-- LUBI Header -->
    <header class="header">

        <a href="../index.php" class="wordmark">
            LUBI<span class="wordmark-dot">.</span>
        </a>

        <nav class="main-nav">

            <a href="../index.php">Home</a>
            <a href="saved.php">Saved Posts</a>
            <a href="profile.php">My Profile</a>

            <?php if (
                isset($_SESSION['userType']) &&
                $_SESSION['userType'] === 'admin'
            ): ?>

                

            <?php endif; ?>

        </nav>

        <div class="header-right">
            <a href="../auth/logout.php" class="button-dark">
                Logout
            </a>
        </div>

    </header>

    <main class="saved-page">

        <a href="../index.php" class="saved-back">
            ← Back to Home
        </a>

        <!-- Heading -->
        <div class="saved-heading">

            <span class="eyebrow">
                LUBI / YOUR COLLECTION
            </span>

            <h1>
                Saved <em>Posts.</em>
            </h1>

            <p>
                Your favourite beauty ideas and inspiration, all in one place.
            </p>

            <span class="saved-count">
                <?php echo count($savedPosts); ?>
                Saved <?php echo count($savedPosts) === 1 ? 'Post' : 'Posts'; ?>
            </span>

        </div>

        <!-- Saved Posts -->
        <?php if (!empty($savedPosts)): ?>

            <div class="saved-grid">

                <?php foreach ($savedPosts as $post): ?>

                    <article class="saved-card">

                        <div class="saved-card-top">

                            <strong>
                                <?php echo savedText($post['username']); ?>
                            </strong>

                            <span class="saved-category">
                                <?php echo savedText($post['categoryName']); ?>
                            </span>

                        </div>

                        <?php if (!empty($post['file'])): ?>

                            <img
                                src="../<?php echo savedText($post['file']); ?>"
                                alt="Saved post image"
                                class="saved-card-image"
                            >

                        <?php endif; ?>

                        <p class="saved-card-caption">
                            <?php echo nl2br(savedText($post['caption'])); ?>
                        </p>

                        <div class="saved-card-actions">

                            <a
                                href="../posts/post.php?postID=<?php echo (int)$post['postID']; ?>"
                                class="saved-view-button"
                            >
                                View Post
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="saved-empty">

                <h2>No saved posts yet.</h2>

                <p>
                    Explore the community and save posts that inspire you.
                </p>

                <a href="../index.php" class="saved-view-button">
                    
                    Explore Posts
                </a>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>
