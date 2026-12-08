<?php

// Include the session functions
require_once "../includes/session.php";

// Check if the user is logged in
confirm_logged_in();

// Include the database connection
require_once "../dbcon.php";

// Include the Post class
require_once "../classes/Post.php";

// Create the Database object
$database = new Database();

// Create the PDO connection
$dbCon = $database->connect();

// Create a Post object
$postObject = new Post($dbCon);

// Get all categories from the database
$categoryQuery = $dbCon->prepare(
    "SELECT * FROM category"
);

$categoryQuery->execute();

$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);

// Generate a one-time submission token when opening the form.
// This is separate from the CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $_SESSION['post_submission_token'] = bin2hex(random_bytes(32));
}

// Check if the form was submitted
if (isset($_POST['submit'])) {

    // Prevent post spam
    if (
        isset($_SESSION['last_post_time']) &&
        time() - $_SESSION['last_post_time'] < 3
    ) {
        die("Please wait a few seconds before creating another post.");
    }

    // Check the CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // Check the one-time submission token
    $submittedToken = $_POST['post_submission_token'] ?? '';
    $savedToken = $_SESSION['post_submission_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !is_string($savedToken) ||
        $savedToken === '' ||
        !hash_equals($savedToken, $submittedToken)
    ) {
        die("Invalid or already used post submission token.");
    }

    // Get form values
    $categoryID = filter_input(
        INPUT_POST,
        'categoryID',
        FILTER_VALIDATE_INT
    );

    $caption = trim($_POST['caption'] ?? '');

    // Check if category ID is valid
    if ($categoryID === false || $categoryID === null) {
        die("Invalid category.");
    }

    // Check if caption is empty
    if (empty($caption)) {
        die("Caption is required.");
    }

    // Get the logged in user ID from the session
    $userID = $_SESSION['userID'];

    // Track only a file successfully uploaded by this request
    $uploadedFilePath = null;

    try {

        // Start the transaction
        $dbCon->beginTransaction();

        // Create the new post
        $postID = $postObject->createPost(
            $userID,
            $categoryID,
            $caption
        );

        // Check if an image was uploaded
        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] == 0
        ) {

            // Get uploaded file information
            $tempName = $_FILES['image']['tmp_name'];

            // Get uploaded file size
            $fileSize = $_FILES['image']['size'];

            // Maximum file size: 5 MB
            $maxFileSize = 5 * 1024 * 1024;

            if ($fileSize > $maxFileSize) {
                throw new Exception("Image file is too large.");
            }

            // Check the real MIME type
            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $realFileType = finfo_file($fileInfo, $tempName);
            finfo_close($fileInfo);

            // Allowed image types
            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$realFileType])) {
                throw new Exception(
                    "Only JPEG, PNG and WebP images are allowed."
                );
            }

            // Get image dimensions
            $imageInfo = getimagesize($tempName);

            if ($imageInfo === false) {
                throw new Exception(
                    "Uploaded file is not a valid image."
                );
            }

            $imageWidth = $imageInfo[0];
            $imageHeight = $imageInfo[1];

            // Maximum image dimensions
            $maxWidth = 4200;
            $maxHeight = 4200;

            if (
                $imageWidth > $maxWidth ||
                $imageHeight > $maxHeight
            ) {
                throw new Exception(
                    "Image dimensions are too large."
                );
            }

            // Create a unique filename
            $newFileName = bin2hex(random_bytes(16))
                . "." . $allowedTypes[$realFileType];

            // Create the upload paths
             $uploadPath = "../uploads/" . $newFileName;
             $databasePath = "uploads/" . $newFileName;

            // Move the uploaded file
            if (move_uploaded_file($tempName, $uploadPath)) {
                $uploadedFilePath = $uploadPath;

                // Save media information in the database
                if (!$postObject->addMedia(
                    $postID,
                    $databasePath,
                    $realFileType
                )) {
                    throw new Exception("Could not save image information.");
                }
                // Save the transaction
                $dbCon->commit();

                // Invalidate the one-time token after success
                unset($_SESSION['post_submission_token']);

                // Save the time of the last created post
                $_SESSION['last_post_time'] = time();

                // Redirect to the created post
                header("Location: post.php?postID=" . $postID);
                exit();

            } else {

                throw new Exception("Image upload failed.");
            }

        } else {

            throw new Exception("No image was uploaded.");
        }

    } catch (Exception $error) {

        // Undo database changes if something failed
        if ($dbCon->inTransaction()) {
            $dbCon->rollBack();
        }

        // Remove only the image uploaded by this failed request
        if ($uploadedFilePath !== null && is_file($uploadedFilePath)) {
            unlink($uploadedFilePath);
        }

        $message = $error->getMessage();
    }
}

// Escape output safely
function createPostText($value) {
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

    <title>LUBI — Create Post</title>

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
            <a href="../profile/profile.php">My Profile</a>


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

    <main class="create-post-page">

        <a href="../index.php" class="create-post-back">
            ← Back to Home
        </a>

        <!-- Page heading -->
        <div class="create-post-heading">

            <span class="eyebrow">
                LUBI / COMMUNITY
            </span>

            <h1>
                Create <em>Post.</em>
            </h1>

            <p>
                Share your beauty inspiration, ideas and creativity
                with the LUBI community.
            </p>

        </div>

        <!-- Create Post form -->
        <section class="create-post-card">

            <h2>Share Something New</h2>

            <!-- Display error message -->
            <?php if (isset($message)): ?>

                <div class="create-post-error" role="alert">
                    <?php echo createPostText($message); ?>
                </div>

            <?php endif; ?>

            <form
                action="createPost.php"
                method="post"
                enctype="multipart/form-data"
            >

                <!-- Existing CSRF protection -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo createPostText(csrf_token()); ?>"
                >

                <!-- New one-time post submission token -->
                <input
                    type="hidden"
                    name="post_submission_token"
                    value="<?php echo createPostText($_SESSION['post_submission_token'] ?? ''); ?>"
                >

                <!-- Category -->
                <div class="create-post-field">

                    <label for="categoryID">
                        Category
                    </label>

                    <select
                        name="categoryID"
                        id="categoryID"
                        required
                    >

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?php echo (int) $category['categoryID']; ?>"
                            >
                                <?php echo createPostText($category['name']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Caption -->
                <div class="create-post-field">

                    <label for="caption">
                        Caption
                    </label>

                    <textarea
                        name="caption"
                        id="caption"
                        placeholder="Tell the community about your post..."
                        required
                    ><?php echo createPostText($_POST['caption'] ?? ''); ?></textarea>

                </div>

                <!-- Image upload -->
                <div class="create-post-field">

                    <label for="image">
                        Upload Image
                    </label>

                    <input
                        type="file"
                        name="image"
                        id="image"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >

                    <p class="create-post-hint">
                        Supported formats: JPG, PNG and WebP.
                        Maximum file size: 5 MB.
                    </p>

                </div>

                <!-- Buttons -->
                <div class="create-post-actions">

                    <button
                        type="submit"
                        name="submit"
                        class="create-post-submit"
                    >
                        Create Post
                    </button>

                    <a
                        href="../index.php"
                        class="create-post-cancel"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>
