
<?php

// Include the session functions
require_once "../includes/session.php";

// Check if the user is logged in
confirm_logged_in();

// Include the database connection
require_once "../dbcon.php";

// Include the Post class
require_once "../classes/Post.php";

// Create the database connection
$database = new Database();
$dbCon = $database->connect();

// Create a Post object
$postObject = new Post($dbCon);

// Get all categories
$categoryQuery = $dbCon->prepare(
    "SELECT * FROM category"
);
$categoryQuery->execute();
$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);

// Generate a one-time token when opening the form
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

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // Check one-time submission token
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

    // Validate category
    if (
        $categoryID === false ||
        $categoryID === null
    ) {
        die("Invalid category.");
    }

    // Validate caption
    if ($caption === '') {
        die("Caption is required.");
    }

    if (strlen($caption) > 255) {
        die("Caption cannot exceed 255 characters.");
    }

    // Check that the category exists
    $checkCategory = $dbCon->prepare(
        "SELECT categoryID
         FROM category
         WHERE categoryID = :categoryID"
    );

    $checkCategory->execute([
        ':categoryID' => $categoryID
    ]);

    if (!$checkCategory->fetch(PDO::FETCH_ASSOC)) {
        die("Category does not exist.");
    }

    // Get the logged in user
    $userID = $_SESSION['userID'];

    // Track uploaded file for cleanup if needed
    $uploadedFilePath = null;

    try {

        // Check if an image was selected
        if (!isset($_FILES['image'])) {
            throw new Exception("Please select an image.");
        }

        // Check for upload errors
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception(
                "Image upload failed. Please try again."
            );
        }

        // Get uploaded file information
        $tempName = $_FILES['image']['tmp_name'];
        $fileSize = $_FILES['image']['size'];

        // Check the uploaded file
        if (!is_uploaded_file($tempName)) {
            throw new Exception("Invalid image upload.");
        }

        // Maximum file size: 5 MB
        $maxFileSize = 5 * 1024 * 1024;

        if ($fileSize > $maxFileSize) {
            throw new Exception("Image file is too large.");
        }

        // Check real MIME type
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($fileInfo === false) {
            throw new Exception("Could not check image type.");
        }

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

        // Check image validity and dimensions
        $imageInfo = getimagesize($tempName);

        if ($imageInfo === false) {
            throw new Exception(
                "Uploaded file is not a valid image."
            );
        }

        $imageWidth = $imageInfo[0];
        $imageHeight = $imageInfo[1];

        // Limit extreme dimensions to avoid exhausting server memory
        if ($imageWidth < 1 || $imageHeight < 1 ||
            $imageWidth > 8000 || $imageHeight > 8000 ||
            $imageWidth * $imageHeight > 24000000) {
            throw new Exception("Image dimensions are not supported.");
        }

        // GD is needed to resize and compress images
        if (!extension_loaded('gd')) {
            throw new Exception("Image processing is unavailable on this server.");
        }

        // Load the image according to its real file type
        if ($realFileType === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $sourceImage = @imagecreatefromjpeg($tempName);
        } elseif ($realFileType === 'image/png' && function_exists('imagecreatefrompng')) {
            $sourceImage = @imagecreatefrompng($tempName);
        } elseif ($realFileType === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $sourceImage = @imagecreatefromwebp($tempName);
        } else {
            throw new Exception("This image format is not supported by the server.");
        }

        if ($sourceImage === false) {
            throw new Exception("Could not open the uploaded image.");
        }

        // Resize only if larger than 1600 pixels, keeping proportions
        $maxDimension = 1600;
        $scale = min(1, $maxDimension / max($imageWidth, $imageHeight));
        $newWidth = max(1, (int) round($imageWidth * $scale));
        $newHeight = max(1, (int) round($imageHeight * $scale));

        $optimizedImage = imagecreatetruecolor($newWidth, $newHeight);
        if ($optimizedImage === false) {
            imagedestroy($sourceImage);
            throw new Exception("Could not process the image.");
        }

        // Keep transparent backgrounds for PNG and WebP
        if ($realFileType !== 'image/jpeg') {
            imagealphablending($optimizedImage, false);
            imagesavealpha($optimizedImage, true);
            $transparent = imagecolorallocatealpha($optimizedImage, 0, 0, 0, 127);
            imagefill($optimizedImage, 0, 0, $transparent);
        }

        $resized = imagecopyresampled(
            $optimizedImage, $sourceImage,
            0, 0, 0, 0,
            $newWidth, $newHeight, $imageWidth, $imageHeight
        );
        imagedestroy($sourceImage);

        if (!$resized) {
            imagedestroy($optimizedImage);
            throw new Exception("Could not resize the image.");
        }

        // Save an optimized file with a random filename
        $newFileName = bin2hex(random_bytes(16))
            . "." . $allowedTypes[$realFileType];
        $uploadPath = "../uploads/" . $newFileName;
        $databasePath = "uploads/" . $newFileName;

        // Remember the path so failed requests can clean up the file
        $uploadedFilePath = $uploadPath;

        if ($realFileType === 'image/jpeg') {
            $saved = imagejpeg($optimizedImage, $uploadPath, 82);
        } elseif ($realFileType === 'image/png') {
            $saved = imagepng($optimizedImage, $uploadPath, 7);
        } else {
            $saved = function_exists('imagewebp')
                && imagewebp($optimizedImage, $uploadPath, 82);
        }
        imagedestroy($optimizedImage);

        if (!$saved || !is_file($uploadPath) || filesize($uploadPath) === 0) {
            throw new Exception("Could not save the optimized image.");
        }

        // Create the post and its media record together
        $dbCon->beginTransaction();
        $postID = $postObject->createPost(
            $userID,
            $categoryID,
            $caption
        );

        // Save media information
        if (!$postObject->addMedia(
            $postID,
            $databasePath,
            $realFileType
        )) {
            throw new Exception(
                "Could not save image information."
            );
        }

        // Save database changes
        $dbCon->commit();

        // Invalidate one-time token
        unset($_SESSION['post_submission_token']);

        // Save last post time
        $_SESSION['last_post_time'] = time();

        // Redirect to created post
        header("Location: post.php?postID=" . $postID);
        exit();

    } catch (Exception $error) {

        // Undo database changes
        if ($dbCon->inTransaction()) {
            $dbCon->rollBack();
        }

        // Remove uploaded image if the request failed
        if (
            $uploadedFilePath !== null &&
            is_file($uploadedFilePath)
        ) {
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

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo createPostText(csrf_token()); ?>"
                >

                <!-- One-time submission token -->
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
                        maxlength="255"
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
