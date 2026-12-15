<?php

// Include session functions
require_once "../includes/session.php";

// Check if user is logged in
confirm_logged_in();

// Include database and Course class
require_once "../dbcon.php";
require_once "../classes/Course.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create Course object
$courseObject = new Course($dbCon);

// Only professionals and admins can create courses
if (
    $_SESSION['userType'] !== 'professional' &&
    $_SESSION['userType'] !== 'admin'
) {
    die("Access denied.");
}

// Get categories
$categoryQuery = $dbCon->prepare(
    "SELECT categoryID, name
     FROM category
     ORDER BY name"
);

$categoryQuery->execute();
$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);

// Handle course creation
if (isset($_POST['submit'])) {

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // Get form values
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $startDate = $_POST['startDate'] ?? '';
    $endDate = $_POST['endDate'] ?? '';

    $categoryID = filter_input(
        INPUT_POST,
        'categoryID',
        FILTER_VALIDATE_INT
    );

    // Validate title
    if (empty($title)) {
        die("Title is required.");
    }

    if (strlen($title) > 150) {
        die("Title is too long.");
    }

    // Validate description
    if (empty($description)) {
        die("Description is required.");
    }

    if (empty($startDate) || empty($endDate)) {
        die("Start date and end date are required.");
    }

    if ($endDate < $startDate) {
        die("End date cannot be before start date.");
    }

    // Validate category
    if ($categoryID === false || $categoryID === null) {
        die("Invalid category.");
    }

    // Check that category exists
    $categoryCheck = $dbCon->prepare(
        "SELECT categoryID
         FROM category
         WHERE categoryID = :categoryID"
    );

    $categoryCheck->execute([
        ':categoryID' => $categoryID
    ]);

    if (!$categoryCheck->fetch(PDO::FETCH_ASSOC)) {
        die("Category does not exist.");
    }

    // Logged in user becomes course owner
    $professionalID = $_SESSION['userID'];

    // Create course
    $courseID = $courseObject->createCourse(
        $title,
        $description,
        $professionalID,
        $categoryID,
        $startDate,
        $endDate
    );

    // Redirect to course page
    header("Location: course.php?courseID=" . $courseID);
    exit();
}

// Escape text safely
function createCourseText($value) {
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

    <title>LUBI — Create Course</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/course.css">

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
            <a href="courses.php">Courses</a>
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

    <main class="create-course-page">

        <a href="courses.php" class="create-course-back">
            ← Back to Courses
        </a>

        <!-- Page heading -->
        <div class="create-course-heading">

            <span class="eyebrow">
                LUBI / LEARN & GROW
            </span>

            <h1>
                Create <em>Course.</em>
            </h1>

            <p>
                Share your expertise and help others
                develop their beauty skills.
            </p>

        </div>

        <!-- Create Course form -->
        <section class="create-course-card">

            <h2>Course Information</h2>

            <form
                action="createCourse.php"
                method="post"
            >

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo createCourseText(csrf_token()); ?>"
                >

                <!-- Title -->
                <div class="create-course-field">

                    <label for="title">
                        Course Title
                    </label>

                    <input
                        type="text"
                        name="title"
                        id="title"
                        maxlength="150"
                        placeholder="e.g. Beginner Makeup Course"
                        required
                    >

                </div>

                <!-- Description -->
                <div class="create-course-field">

                    <label for="description">
                        Course Description
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        placeholder="Describe what learners will learn..."
                        required
                    ></textarea>

                </div>

                <!-- Category -->
                <div class="create-course-field">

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
                                <?php echo createCourseText($category['name']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Start Date -->
                <div class="create-course-field">

                    <label for="startDate">
                        Start Date
                    </label>

                    <input
                        type="date"
                        name="startDate"
                        id="startDate"
                        required
                    >

                </div>

                <!-- End Date -->
                <div class="create-course-field">

                    <label for="endDate">
                        End Date
                    </label>

                    <input
                        type="date"
                        name="endDate"
                        id="endDate"
                        required
                    >

                </div>

                <!-- Buttons -->
                <div class="create-course-actions">

                    <button
                        type="submit"
                        name="submit"
                        class="create-course-submit"
                    >
                        Create Course
                    </button>

                    <a
                        href="courses.php"
                        class="create-course-cancel"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>
