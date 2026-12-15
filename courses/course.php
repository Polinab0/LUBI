<?php

// Include session functions
require_once "../includes/session.php";
confirm_logged_in();

// Include database and Course class
require_once "../dbcon.php";
require_once "../classes/Course.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create Course object
$courseObject = new Course($dbCon);

// Get course ID from URL
$courseID = filter_input(
    INPUT_GET,
    'courseID',
    FILTER_VALIDATE_INT
);

if (!$courseID) {
    header("Location: courses.php");
    exit();
}

// Get course information
$course = $courseObject->getCourseById($courseID);

if (!$course) {
    http_response_code(404);
}

// Get enrollment count
$enrollmentCount = $course
    ? $courseObject->getEnrollmentCount($courseID)
    : 0;

// Get logged in user
$userID = $_SESSION['userID'];

// Check enrollment only if course exists
$isEnrolled = false;

if ($course) {
    $isEnrolled = $courseObject->isUserEnrolled(
        $userID,
        $courseID
    );
}

// Check if user can manage this course
$canManage = false;

if ($course) {
    $canManage = (
        $course['professionalID'] == $userID ||
        $_SESSION['userType'] === 'admin'
    );
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !verify_csrf_token($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    if (!$course) {
        die("Course not found.");
    }

    // Enroll learner
    if (
        isset($_POST['enroll']) &&
        $_SESSION['userType'] === 'learner'
    ) {
        if (!$isEnrolled) {
            $courseObject->enrollUser($userID, $courseID);
        }

        header("Location: course.php?courseID=" . $courseID);
        exit();
    }

    // Unenroll learner
    if (
        isset($_POST['unenroll']) &&
        $_SESSION['userType'] === 'learner'
    ) {
        if ($isEnrolled) {
            $courseObject->unenrollUser($userID, $courseID);
        }

        header("Location: course.php?courseID=" . $courseID);
        exit();
    }

    // Delete course
    if (isset($_POST['deleteCourse']) && $canManage) {

        $courseObject->deleteCourse($courseID);

        header("Location: courses.php");
        exit();
    }
}

// Escape text safely
function courseText($value) {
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

    <title>LUBI — Course Details</title>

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

    <main class="course-detail-page">

        <a href="courses.php" class="course-detail-back">
            ← Back to Courses
        </a>

        <div class="course-detail-heading">

            <span class="eyebrow">
                LUBI / LEARN & GROW
            </span>

            <h1>
                Course <em>Details.</em>
            </h1>

            <p>
                Explore new skills and grow your beauty expertise.
            </p>

        </div>

        <?php if ($course): ?>

            <article class="course-detail-card">

                <!-- Category -->
                <span class="course-detail-category">
                    <?php echo courseText($course['categoryName']); ?>
                </span>

                <!-- Course title -->
                <h2>
                    <?php echo courseText($course['title']); ?>
                </h2>


            <div class="course-detail-meta">

                <span>
                    <strong>Professional:</strong>
                     <?php echo courseText($course['professionalName']); ?>
                </span>

                 <span>
                    <strong>Start Date:</strong>
                      <?php
                       echo !empty($course['startDate'])
                          ? date('d F Y', strtotime($course['startDate']))
                          : 'Not set';
                       ?>
                   </span>

                   <span>
                       <strong>End Date:</strong>
                       <?php
                           echo !empty($course['endDate'])
                               ? date('d F Y', strtotime($course['endDate']))
                               : 'Not set';
                       ?>
                   </span>


                <span>
                    <strong>Created:</strong>
                     <?php echo courseText($course['createdAt']); ?>
                 </span>

                <span>
                    <strong>Enrolled:</strong>
                     <?php echo (int) $enrollmentCount; ?> learners
                </span>

            </div>

                <!-- Description -->
                <div class="course-detail-description">

                    <h3>About This Course</h3>

                    <p>
                        <?php echo nl2br(
                            courseText($course['description'])
                        ); ?>
                    </p>

                </div>

                <!-- Course actions -->
                <div class="course-detail-actions">

                    <!-- Enroll -->
                    <?php if (
                        $_SESSION['userType'] === 'learner' &&
                        !$isEnrolled
                    ): ?>

                        <form method="post">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo courseText(csrf_token()); ?>"
                            >

                            <button
                                type="submit"
                                name="enroll"
                                class="course-detail-button"
                            >
                                Enroll in Course
                            </button>

                        </form>

                    <?php elseif (
                        $_SESSION['userType'] === 'learner' &&
                        $isEnrolled
                    ): ?>

                        <span class="course-detail-enrolled">
                            Enrolled
                        </span>

                        <form method="post">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo courseText(csrf_token()); ?>"
                            >

                            <button
                                type="submit"
                                name="unenroll"
                                class="course-detail-button course-detail-button-light"
                            >
                                Leave Course
                            </button>

                        </form>

                    <?php endif; ?>

                    <!-- Edit / Delete -->
                    <?php if ($canManage): ?>

                        <a
                            href="editCourse.php?courseID=<?php echo (int) $courseID; ?>"
                            class="course-detail-button course-detail-button-light"
                        >
                            Edit Course
                        </a>

                        <form
                            method="post"
                            onsubmit="return confirm('Are you sure you want to delete this course?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo courseText(csrf_token()); ?>"
                            >

                            <button
                                type="submit"
                                name="deleteCourse"
                                class="course-detail-button course-detail-button-danger"
                            >
                                Delete Course
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </article>

        <?php else: ?>

            <div class="course-detail-not-found">

                <h2>Course not found.</h2>

                <p>
                    This course may have been removed.
                </p>

                <a
                    href="courses.php"
                    class="course-detail-button"
                >
                    Browse Courses
                </a>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>
