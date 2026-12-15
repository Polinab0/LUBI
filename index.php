<?php

require_once __DIR__ . '/includes/cookies.php';
require_once "includes/session.php";

confirm_logged_in();

require_once "dbcon.php";
require_once "classes/Post.php";
require_once "classes/Comment.php";
require_once "classes/Settings.php";

$database = new Database();
$dbCon = $database->connect();

// Create objects
$postObject = new Post($dbCon);
$commentObject = new Comment($dbCon);
$settingsObject = new Settings($dbCon);
$siteSettings = $settingsObject->getSettings();

// Only allow a valid hexadecimal CSS colour
$accentColor = $siteSettings['accentColor'] ?? '#A8B86A';
if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $accentColor)) {
    $accentColor = '#A8B86A';
}

// Check if the like button was pressed
if (isset($_POST['like'])) {

    $postID = $_POST['postID'];
    $userID = $_SESSION['userID'];

    $postObject->likePost(
        $userID,
        $postID
    );

    header("Location: index.php");
    exit();
}

// Check if a comment was submitted
if (isset($_POST['addComment'])) {

    $postID = $_POST['postID'];
    $commentText = $_POST['commentText'];
    $userID = $_SESSION['userID'];

    $commentObject->addComment(
        $userID,
        $postID,
        $commentText
    );

    header("Location: index.php");
    exit();
}

// Get all categories from the database
$categoryQuery = $dbCon->prepare(
    "SELECT * FROM category"
);

$categoryQuery->execute();

$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);

// Check if a category was selected
if (isset($_GET['categoryID'])) {

    $selectedCategoryID = $_GET['categoryID'];

    $posts = $postObject->getPostsByCategory(
        $selectedCategoryID
    );

} else {

    $posts = $postObject->getAllPosts();
}

$latestComments = $commentObject->getLatestComments();

$newestPosts = $postObject->getNewestPosts();

// Use the newest featured post in the homepage spotlight
$featuredPosts = $postObject->getFeaturedPosts();
$spotlightPost = $featuredPosts[0] ?? $posts[0] ?? null;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>LUBI - Discover</title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>

<body style="--site-accent: <?php echo htmlspecialchars($accentColor, ENT_QUOTES, 'UTF-8'); ?>;">

<!-- Header -->

<header class="header">

    <a
        href="index.php"
        class="wordmark"
    >
        LUBI<span class="wordmark-dot">.</span>
    </a>

    <nav class="main-nav">

        <a
            href="index.php"
            class="active"
        >
            Discover
        </a>

        <a href="courses/courses.php">
           Learn
        </a>

        <a href="posts/createPost.php">
            Create +
        </a>

    </nav>

    <div class="header-right">

        <a href="profile/saved.php">
            Saved
        </a>

        <a href="profile/profile.php">
            <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>
        </a>

        <a href="auth/logout.php">
            Logout
        </a>

    </div>

</header>

<main>

    <!-- Hero -->

    <section class="home-hero page-container">

        <div class="hero-copy">

            <div class="hero-kicker">

                <span class="asterisk">
                    ✳
                </span>

                THE BEAUTY OF WHAT'S NEXT

                <span class="issue">
                    ISSUE 001 — YOUR CREATIVE WORLD
                </span>

            </div>

            <h1>

                Beauty is<br>

                what
                <span class="serif">
                    you
                </span>

                <br>

                make it<span class="wordmark-dot">.</span>

            </h1>

            <div class="hero-bottom">

                <p>
                    A space for the curious, the creators,
                    and everyone becoming.
                    Discover work that moves you.
                    Learn from those who make it.
                </p>

                <a
                    href="#discover-feed"
                    class="circle-arrow"
                >
                    →
                </a>

            </div>

        </div>

        <div class="hero-visual">

            <?php if (!empty($spotlightPost['file'])) { ?>

                <img
                    src="<?php echo htmlspecialchars($spotlightPost['file'], ENT_QUOTES, 'UTF-8'); ?>"
                    alt="Featured beauty work"
                >

            <?php } ?>

            <div class="hero-image-label">

                <span>
                    IN THE SPOTLIGHT
                </span>

                <strong>

                    <?php
                    if (!empty($spotlightPost)) {
                        echo htmlspecialchars($spotlightPost['caption'], ENT_QUOTES, 'UTF-8');
                    }
                    ?>

                </strong>

            </div>

            <span class="vertical-caption">
                CREATE · LEARN · GROW · IN BEAUTY
            </span>

        </div>

    </section>

    <!-- Category navigation -->

    <div class="page-container">

        <div class="category-nav">

            <div class="category-label">
                Explore by craft
            </div>

            <div class="category-list">

                <a
                    href="index.php"
                    class="<?php echo !isset($_GET['categoryID']) ? 'active' : ''; ?>"
                >
                    All
                </a>

                <?php foreach ($categories as $category) { ?>

                    <a
                        href="index.php?categoryID=<?php echo $category['categoryID']; ?>"
                        class="<?php
                            if (
                                isset($_GET['categoryID']) &&
                                $_GET['categoryID'] == $category['categoryID']
                            ) {
                                echo 'active';
                            }
                        ?>"
                    >
                        <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>

                <?php } ?>

            </div>

        </div>

    </div>

    <!-- Feed -->

    <section
        class="feed-section page-container"
        id="discover-feed"
    >

        <div class="section-heading">

            <div>

                <div class="eyebrow">
                    01 / TRENDING WORK
                </div>

                <h2>
                    Made to
                    <span class="serif">
                        inspire.
                    </span>
                </h2>

            </div>

            <div class="section-heading-side">

                <p>
                    Fresh perspectives,
                    new techniques,
                    and the work worth
                    looking at twice.
                </p>

            </div>

        </div>

        <div class="editorial-grid">

            <?php foreach ($posts as $post) { ?>

                <article class="post-card">

                    <?php if (!empty($post['file'])) { ?>

                        <a
                            href="posts/post.php?postID=<?php echo $post['postID']; ?>"
                            class="post-image-button"
                        >

                            <img
                                src="<?php echo htmlspecialchars($post['file'], ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Beauty post"
                            >

                        </a>

                    <?php } ?>

                    <div class="post-card-meta">

                        <span>

                            <?php echo htmlspecialchars($post['categoryName'], ENT_QUOTES, 'UTF-8'); ?>

                            /

                            <a href="profile/profile.php?userID=<?php echo (int)$post['userID']; ?>">
                                <?php echo htmlspecialchars($post['username'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>

                        </span>

                    </div>

                    <a
                        href="posts/post.php?postID=<?php echo $post['postID']; ?>"
                        class="post-card-title"
                    >

                        <?php echo htmlspecialchars($post['caption'], ENT_QUOTES, 'UTF-8'); ?>

                        <span>
                            ↗
                        </span>

                    </a>

                    <?php

                    $likeCount =
                        $postObject->getLikeCount(
                            $post['postID']
                        );

                    $commentCount =
                        $commentObject->getCommentCount(
                            $post['postID']
                        );

                    ?>

                    <div class="post-stats">

                        <span>
                            ♡ <?php echo $likeCount; ?>
                        </span>

                        <span>
                            ◌ <?php echo $commentCount; ?>
                        </span>

                    </div>

                </article>

            <?php } ?>

        </div>

    </section>

    <!-- Latest comments -->

    <section class="latest-comments-section page-container">

        <div class="section-heading">

            <div>

                <div class="eyebrow">
                    02 / LATEST COMMENTS
                </div>

                <h2>
                    What people
                    <span class="serif">
                        are saying.
                    </span>
                </h2>

            </div>

        </div>

        <div class="latest-comments-list">

            <?php if (!empty($latestComments)) { ?>

                <?php foreach ($latestComments as $comment) { ?>

                    <article class="latest-comment">

                        <div class="latest-comment-user">
                            <?php echo htmlspecialchars($comment['username'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>

                        <p>
                            <?php echo htmlspecialchars($comment['text'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <a
                            href="posts/post.php?postID=<?php echo $comment['postID']; ?>"
                        >
                            View post →
                        </a>

                    </article>

                <?php } ?>

            <?php } else { ?>

                <p>No comments yet.</p>

            <?php } ?>

        </div>

    </section>

    <!-- Newest pictures -->

    <section class="newest-pictures-section page-container">

        <div class="section-heading">

            <div>

                <div class="eyebrow">
                    03 / NEWEST PICTURES
                </div>

                <h2>
                    Fresh from
                    <span class="serif">
                        the community.
                    </span>
                </h2>

            </div>

        </div>

        <div class="newest-pictures-grid">

            <?php if (!empty($newestPosts)) { ?>

                <?php foreach ($newestPosts as $post) { ?>

                    <article class="newest-picture-card">

                        <?php if (!empty($post['file'])) { ?>

                            <a
                                href="posts/post.php?postID=<?php echo $post['postID']; ?>"
                            >
                                <img
                                    src="<?php echo htmlspecialchars($post['file'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="Newest beauty post"
                                >
                            </a>

                        <?php } ?>

                        <div class="newest-picture-meta">

                            <?php echo htmlspecialchars($post['categoryName'], ENT_QUOTES, 'UTF-8'); ?>

                            /

                            <a href="profile/profile.php?userID=<?php echo (int)$post['userID']; ?>">
                                <?php echo htmlspecialchars($post['username'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>

                        </div>

                        <a
                            href="posts/post.php?postID=<?php echo $post['postID']; ?>"
                            class="newest-picture-title"
                        >
                            <?php echo htmlspecialchars($post['caption'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>

                    </article>

                <?php } ?>

            <?php } else { ?>

                <p>No posts yet.</p>

            <?php } ?>

        </div>

    </section>

    <!-- About LUBI -->

    <section class="about-section page-container">

        <div class="about-grid">

            <div class="about-label">

                <div class="eyebrow">
                    04 / ABOUT LUBI
                </div>

            </div>

            <div class="about-content">

                <h2>
                    Create.
                    <span class="serif">
                        Learn.
                    </span>
                    Grow in beauty.
                </h2>

                <p>
                    <?php echo htmlspecialchars($siteSettings['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p>
                    Our goal is to turn inspiration into skills
                    and skills into expertise.
                </p>

                <div class="site-information">
                    <h3>Rules and regulations</h3>
                    <p><?php echo nl2br(htmlspecialchars($siteSettings['rules'] ?? '', ENT_QUOTES, 'UTF-8')); ?></p>

                    <h3>Contact</h3>
                    <p><?php echo htmlspecialchars($siteSettings['contactEmail'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

            </div>

        </div>

    </section>

</main>

<?php require __DIR__ . '/includes/cookieBanner.php'; ?>

</body>

</html>
