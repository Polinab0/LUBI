<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../includes/session.php";
confirm_logged_in();

require_once "../dbcon.php";
require_once "../classes/Course.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

$courseObject = new Course($dbCon);

// Get course ID
$courseID = filter_input(
    INPUT_GET,
    'courseID',
    FILTER_VALIDATE_INT
);

if (!$courseID) {
    header("Location: courses.php");
    exit();
}

// Get course
$course = $courseObject->getCourseById($courseID);

if (!$course) {
    header("Location: courses.php");
    exit();
}

// Only course owner or admin can edit
if (
    $course['professionalID'] != $_SESSION['userID']
    && $_SESSION['userType'] !== 'admin'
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

// Update course
if (isset($_POST['updateCourse'])) {

    // Check CSRF token
    if (
        !isset($_POST['csrf_token'])
        || !verify_csrf_token($_POST['csrf_token'])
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

    // Validate start and end dates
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

    // Check category exists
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

    // Update course in database
    $courseObject->updateCourse(
        $courseID,
        $title,
        $description,
        $categoryID,
        $startDate,
        $endDate,
    );

    // Redirect to course details
    header("Location: course.php?courseID=" . $courseID);
    exit();
}

// Escape text safely
function editCourseText($value) {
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

    <title>LUBI — Edit Course</title>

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
            <a href="myCourses.php">My Courses</a>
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

    <main class="edit-course-page">

        <a
            href="course.php?courseID=<?php echo (int) $courseID; ?>"
            class="edit-course-back"
        >
            ← Back to Course
        </a>

        <!-- Page heading -->
        <div class="edit-course-heading">

            <span class="eyebrow">
                LUBI / COURSE MANAGEMENT
            </span>

            <h1>
                Edit <em>Course.</em>
            </h1>

            <p>
                Update your course information and keep
                your learning content up to date.
            </p>

        </div>

        <!-- Edit Course form -->
        <section class="edit-course-card">

            <h2>Course Information</h2>

            <form method="post">

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo editCourseText(csrf_token()); ?>"
                >

                <!-- Title -->
                <div class="edit-course-field">

                    <label for="title">
                        Course Title
                    </label>

                    <input
                        type="text"
                        name="title"
                        id="title"
                        maxlength="150"
                        value="<?php echo editCourseText($course['title']); ?>"
                        required
                    >

                </div>

                <!-- Description -->
                <div class="edit-course-field">

                    <label for="description">
                        Course Description
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        required
                    ><?php echo editCourseText($course['description']); ?></textarea>

                </div>

                <!-- Category -->
                <div class="edit-course-field">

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
                                <?php
                                if ($category['name'] === $course['categoryName']) {
                                    echo 'selected';
                                }
                                ?>
                            >
                                <?php echo editCourseText($category['name']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Start Date -->
                <div class="edit-course-field">

                    <label for="startDate">
                        Start Date
                    </label>

                    <input
                        type="date"
                        name="startDate"
                        id="startDate"
                        value="<?php echo editCourseText($course['startDate']); ?>"
                        required
                    >

                </div>

                <!-- End Date -->
                <div class="edit-course-field">

                    <label for="endDate">
                        End Date
                    </label>

                    <input
                        type="date"
                        name="endDate"
                        id="endDate"
                        value="<?php echo editCourseText($course['endDate']); ?>"
                        required
                    >

                </div>

                <!-- Buttons -->
                <div class="edit-course-actions">

                    <button
                        type="submit"
                        name="updateCourse"
                        class="edit-course-submit"
                    >
                        Save Changes
                    </button>

                    <a
                        href="course.php?courseID=<?php echo (int) $courseID; ?>"
                        class="edit-course-cancel"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>
