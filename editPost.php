
<?php

// Include session functions
require_once "includes/session.php";

// Include database connection
require_once "dbcon.php";

// Include Post class
require_once "classes/Post.php";

// Only logged-in users can edit posts
confirm_logged_in();

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create Post object
$postObject = new Post($dbCon);

// Get the logged-in user ID
$userID = (int) $_SESSION['userID'];

// Get the post ID from the URL
$postID = filter_input(
    INPUT_GET,
    'postID',
    FILTER_VALIDATE_INT
);

// Check if post ID is valid
if (!$postID || $postID < 1) {
    http_response_code(400);
    die("Invalid post ID.");
}

// Find the post
$post = $postObject->getPostById($postID);

// Check if post exists
if (!$post) {
    http_response_code(404);
    die("Post not found.");
}

// Check if this user owns the post
if ((int) $post['userID'] !== $userID) {
    http_response_code(403);
    die("You cannot edit this post.");
}

$message = "";

// Check if the edit form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        http_response_code(403);
        die("Invalid CSRF token.");
    }

    // Get the new caption
    $caption = trim($_POST['caption'] ?? '');

    // Validate the caption
    if ($caption === '') {

        $message = "Caption cannot be empty.";

    } elseif (mb_strlen($caption) > 1000) {

        $message = "Caption cannot be longer than 1000 characters.";

    } else {

        // Update the post in the database
        $updated = $postObject->updatePost(
            $postID,
            $userID,
            $caption
        );

        if ($updated) {

            // Return to the updated post
            header(
                "Location: post.php?postID=" . $postID
            );
            exit();

        } else {

            $message = "Could not update the post.";
        }
    }

    // Keep the entered caption if validation fails
    $post['caption'] = $caption;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Post - LUBI</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <main class="login-container">

        <section class="login-card">

            <h1>Edit Post</h1>

            <p>
                Update your post caption.
            </p>

            <?php if ($message !== ""): ?>

                <p class="login-error" role="alert">
                    <?php echo htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </p>

            <?php endif; ?>

            <form
                action="editPost.php?postID=<?php echo $postID; ?>"
                method="post"
            >

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(
                        csrf_token(),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                >

                <label for="caption">
                    Post Caption
                </label>

                <textarea
                    name="caption"
                    id="caption"
                    rows="6"
                    maxlength="1000"
                    required
                ><?php echo htmlspecialchars(
                    $post['caption'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?></textarea>

                <button type="submit">
                    Save Changes
                </button>

            </form>

            <p>
                <a href="post.php?postID=<?php echo $postID; ?>">
                    Cancel
                </a>
            </p>

        </section>

    </main>

</body>

</html>
