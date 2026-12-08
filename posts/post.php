
<?php

// Include session functions
require_once "../includes/session.php";

// Check if user is logged in
confirm_logged_in();

require_once "../dbcon.php";
require_once "../classes/Post.php";
require_once "../classes/Comment.php";
require_once "../classes/Report.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create objects
$postObject = new Post($dbCon);
$commentObject = new Comment($dbCon);
$reportObject = new Report($dbCon);

// Get logged in user
$userID = $_SESSION['userID'];

// Get post ID
$postID = filter_input(
    INPUT_GET,
    'postID',
    FILTER_VALIDATE_INT
);

if (!$postID) {
    header("Location: ../index.php");
    exit();
}

// Get post
$post = $postObject->getPostById($postID);

// Handle like
if (isset($_POST['like'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$post) {
        die("Post not found.");
    }

    $postObject->likePost($userID, $postID);

    header("Location: post.php?postID=" . $postID);
    exit();
}

// Handle delete post
if (isset($_POST['deletePost'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$post) {
        die("Post not found.");
    }

    if (
        (int) $post['userID'] !== (int) $userID &&
        ($_SESSION['userType'] ?? '') !== 'admin'
    ) {
        die("You are not allowed to delete this post.");
    }

    $postObject->deletePost($postID);

    header("Location: ../index.php");
    exit();
}

// Handle adding a comment
if (isset($_POST['addComment'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$post) {
        die("Post not found.");
    }

    $commentText = trim($_POST['commentText'] ?? '');

    if ($commentText === '' || mb_strlen($commentText) > 255) {
        die("Comment must contain between 1 and 255 characters.");
    }

    $commentObject->addComment(
        $userID,
        $postID,
        $commentText
    );

    header("Location: post.php?postID=" . $postID);
    exit();
}

// Handle editing a comment
if (isset($_POST['editComment'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$post) {
        die("Post not found.");
    }

    $commentID = filter_var(
        $_POST['commentID'] ?? null,
        FILTER_VALIDATE_INT
    );

    $commentText = trim($_POST['commentText'] ?? '');

    if (!$commentID) {
        die("Invalid comment.");
    }

    if ($commentText === '' || mb_strlen($commentText) > 255) {
        die("Comment must contain between 1 and 255 characters.");
    }

    $comment = $commentObject->getCommentById($commentID);

    if (
        !$comment ||
        (int) $comment['postID'] !== (int) $postID
    ) {
        die("Comment not found.");
    }

    if ((int) $comment['userID'] !== (int) $userID) {
        die("You cannot edit this comment.");
    }

    $updated = $commentObject->updateComment(
        $commentID,
        $userID,
        $commentText
    );

    if (!$updated) {
        die("Could not update comment.");
    }

    header("Location: post.php?postID=" . $postID);
    exit();
}

// Handle deleting a comment
if (isset($_POST['deleteComment'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$post) {
        die("Post not found.");
    }

    $commentID = filter_var(
        $_POST['commentID'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$commentID) {
        die("Invalid comment.");
    }

    $comment = $commentObject->getCommentById($commentID);

    if (
        !$comment ||
        (int) $comment['postID'] !== (int) $postID
    ) {
        die("Comment not found.");
    }

    if ((int) $comment['userID'] !== (int) $userID) {
        die("You cannot delete this comment.");
    }

    $deleted = $commentObject->deleteComment(
        $commentID,
        $userID
    );

    if (!$deleted) {
        die("Could not delete comment.");
    }

    header("Location: post.php?postID=" . $postID);
    exit();
}

// Handle reporting a post
if (isset($_POST['reportPost'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$post) {
        die("Post not found.");
    }

    if ((int) $post['userID'] === (int) $userID) {
        die("You cannot report your own post.");
    }

    $reason = trim($_POST['reason'] ?? '');

    if ($reason === '' || mb_strlen($reason) > 255) {
        die("Please provide a valid reason (1-255 characters).");
    }

    $query = $dbCon->prepare(
        "INSERT INTO post_report (postID, userID, reason)
         VALUES (:postID, :userID, :reason)"
    );

    try {
        $query->execute([
            ':postID' => $postID,
            ':userID' => $userID,
            ':reason' => $reason
        ]);
    } catch (PDOException $e) {
        // Unique constraint prevents duplicate reports by the same user.
        if ($e->getCode() !== '23000') {
            throw $e;
        }
    }

    header("Location: post.php?postID=" . $postID . "&reported=1");
    exit();
}

// Check if post is saved
$query = $dbCon->prepare(
    "SELECT postID FROM saved_post
     WHERE userID = :userID
     AND postID = :postID"
);

$query->execute([
    ':userID' => $userID,
    ':postID' => $postID
]);

$isSaved = $query->fetch(PDO::FETCH_ASSOC) !== false;

// Get like count
$likeCount = $postObject->getLikeCount($postID);

// NEW: Comment pagination
$commentsPerPage = 5;

// Get total number of comments
$commentCount = (int) $commentObject->getCommentCount($postID);

// Calculate total pages
$totalPages = max(
    1,
    (int) ceil($commentCount / $commentsPerPage)
);

// Get requested page
$currentPage = filter_input(
    INPUT_GET,
    'page',
    FILTER_VALIDATE_INT
);

// Default to page 1
if (!$currentPage || $currentPage < 1) {
    $currentPage = 1;
}

// Prevent pages beyond the last page
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

// Calculate SQL offset
$offset = ($currentPage - 1) * $commentsPerPage;

// Get only five comments for the current page
$comments = $commentObject->getComments(
    $postID,
    $commentsPerPage,
    $offset
);

// Escape text safely
function postText($value) {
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

    <title>LUBI — Post</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/posts.css">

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
            <a href="../profile/saved.php">Saved Posts</a>

            <?php if (
                isset($_SESSION['userType']) &&
                $_SESSION['userType'] === 'admin'
            ): ?>
                <a href="../admin/admin.php">Admin Panel</a>
            <?php endif; ?>
        </nav>

        <div class="header-right">
            <a href="../auth/logout.php" class="button-dark">
                Logout
            </a>
        </div>

    </header>

    <main class="post-detail-page">

        <a href="../index.php" class="post-detail-back">
            ← Back to Feed
        </a>

        <div class="post-detail-heading">
            <span class="eyebrow">LUBI / COMMUNITY</span>

            <h1>
                Community <em>Post.</em>
            </h1>

            <p>
                Discover ideas, share inspiration and connect with others.
            </p>
        </div>

        <?php if ($post): ?>

            <article class="post-detail-card">

                <div class="post-detail-author">

                    <strong>
                        <a href="../profile/profile.php?userID=<?php echo (int) $post['userID']; ?>">
                            <?php echo postText($post['username']); ?>
                        </a>
                    </strong>

                    <span class="post-detail-category">
                        <?php echo postText($post['categoryName']); ?>
                    </span>

                </div>

                <?php if (!empty($post['file'])): ?>

                    <img
                        src="../<?php echo postText($post['file']); ?>"
                        alt="Post image"
                        class="post-detail-image"
                    >

                <?php endif; ?>

                <p class="post-detail-caption">
                    <?php echo nl2br(postText($post['caption'])); ?>
                </p>

                <div class="post-detail-actions">

                    <?php if (isset($_GET['reported']) && $_GET['reported'] === '1'): ?>
                        <p role="status">Your report has been received.</p>
                    <?php endif; ?>

                    <!-- Save / Unsave -->
                    <form action="savePost.php" method="post">

                        <input
                            type="hidden"
                            name="postID"
                            value="<?php echo (int) $postID; ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo postText(csrf_token()); ?>"
                        >

                        <button
                            type="submit"
                            class="post-detail-button"
                        >
                            <?php echo $isSaved ? 'Unsave Post' : 'Save Post'; ?>
                        </button>

                    </form>

                    <!-- Like -->
                    <form
                        action="post.php?postID=<?php echo (int) $postID; ?>"
                        method="post"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo postText(csrf_token()); ?>"
                        >

                        <button
                            type="submit"
                            name="like"
                            class="post-detail-button post-detail-button-dark"
                        >
                            Like · <?php echo (int) $likeCount; ?>
                        </button>

                    </form>

                    <!-- Report Post -->
                    <?php if ((int) $post['userID'] !== (int) $userID): ?>
                        <form action="post.php?postID=<?php echo (int) $postID; ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo postText(csrf_token()); ?>">
                            <input type="text" name="reason" placeholder="Reason for reporting" maxlength="255" required>
                            <button type="submit" name="reportPost" class="post-detail-button">Report Post</button>
                        </form>
                    <?php endif; ?>

                    <!-- Edit Post: only the owner can edit -->
                    <?php if ((int) $post['userID'] === (int) $userID): ?>

                        <a
                            href="editPost.php?postID=<?php echo (int) $postID; ?>"
                            class="post-detail-button"
                        >
                            Edit Post
                        </a>

                    <?php endif; ?>

                    <!-- Delete Post -->
                    <?php if (
                        (int) $post['userID'] === (int) $userID ||
                        ($_SESSION['userType'] ?? '') === 'admin'
                    ): ?>

                        <form
                            action="post.php?postID=<?php echo (int) $postID; ?>"
                            method="post"
                            onsubmit="return confirm('Are you sure you want to delete this post?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo postText(csrf_token()); ?>"
                            >

                            <button
                                type="submit"
                                name="deletePost"
                                class="post-detail-button post-detail-button-danger"
                            >
                                Delete Post
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </article>

            <!-- Comments -->
            <section class="post-detail-comments" id="comments">

                <h2>
                    Comments <em>(<?php echo (int) $commentCount; ?>)</em>
                </h2>

                <p>Join the conversation.</p>

                <form
                    action="post.php?postID=<?php echo (int) $postID; ?>"
                    method="post"
                    class="post-detail-comment-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo postText(csrf_token()); ?>"
                    >

                    <input
                        type="text"
                        name="commentText"
                        placeholder="Write a comment..."
                        maxlength="255"
                        required
                    >

                    <button
                        type="submit"
                        name="addComment"
                        class="post-detail-button post-detail-button-dark"
                    >
                        Comment
                    </button>

                </form>

                <?php if (empty($comments)): ?>

                    <p class="post-detail-empty">
                        No comments yet. Be the first to comment!
                    </p>

                <?php else: ?>

                    <?php foreach ($comments as $comment): ?>

                        <div class="post-detail-comment">

                            <strong>
                                <?php echo postText($comment['username']); ?>
                            </strong>

                            <p>
                                <?php echo nl2br(postText($comment['text'])); ?>
                            </p>

                            <!-- Only the comment owner can edit or delete -->
                            <?php if (
                                (int) $comment['userID'] === (int) $userID
                            ): ?>

                                <!-- Edit Comment -->
                                <form
                                    action="post.php?postID=<?php echo (int) $postID; ?>"
                                    method="post"
                                    class="post-detail-edit-comment"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo postText(csrf_token()); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="commentID"
                                        value="<?php echo (int) $comment['commentID']; ?>"
                                    >

                                    <input
                                        type="text"
                                        name="commentText"
                                        value="<?php echo postText($comment['text']); ?>"
                                        maxlength="255"
                                        required
                                    >

                                    <button
                                        type="submit"
                                        name="editComment"
                                        class="post-detail-button"
                                    >
                                        Save Changes
                                    </button>

                                </form>

                                <!-- Delete Comment -->
                                <form
                                    action="post.php?postID=<?php echo (int) $postID; ?>"
                                    method="post"
                                    class="post-detail-delete-comment"
                                    onsubmit="return confirm('Are you sure you want to delete this comment?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo postText(csrf_token()); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="commentID"
                                        value="<?php echo (int) $comment['commentID']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="deleteComment"
                                        class="post-detail-button post-detail-button-danger"
                                    >
                                        Delete Comment
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <!-- NEW: Pagination navigation -->
                <?php if ($totalPages > 1): ?>

                    <nav
                        class="post-detail-pagination"
                        aria-label="Comment pages"
                    >

                        <!-- Previous page -->
                        <?php if ($currentPage > 1): ?>

                            <a href="post.php?postID=<?php echo (int) $postID; ?>&amp;page=<?php echo $currentPage - 1; ?>#comments">
                                Previous
                            </a>

                        <?php endif; ?>

                        <!-- Page numbers -->
                        <?php for ($page = 1; $page <= $totalPages; $page++): ?>

                            <?php if ($page === $currentPage): ?>

                                <span class="active" aria-current="page">
                                    <?php echo $page; ?>
                                </span>

                            <?php else: ?>

                                <a href="post.php?postID=<?php echo (int) $postID; ?>&amp;page=<?php echo $page; ?>#comments">
                                    <?php echo $page; ?>
                                </a>

                            <?php endif; ?>

                        <?php endfor; ?>

                        <!-- Next page -->
                        <?php if ($currentPage < $totalPages): ?>

                            <a href="post.php?postID=<?php echo (int) $postID; ?>&amp;page=<?php echo $currentPage + 1; ?>#comments">
                                Next
                            </a>

                        <?php endif; ?>

                    </nav>

                    <p class="post-detail-page-info">
                        Page <?php echo $currentPage; ?>
                        of <?php echo $totalPages; ?>
                    </p>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <div class="post-detail-card">
                <p>Post not found.</p>
            </div>

        <?php endif; ?>

    </main>

</body>

</html>
