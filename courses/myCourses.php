
<?php

require_once "../includes/session.php";
confirm_logged_in();

require_once "../dbcon.php";
require_once "../classes/Course.php";

// Connect to database
$database = new Database();
$dbCon = $database->connect();

// Create Course object
$courseObject = new Course($dbCon);

// Get logged in user
$userID = $_SESSION['userID'];

// Get courses for this user
if ($_SESSION['userType'] === 'professional') {
    $courses = $courseObject->getCoursesByProfessional($userID);
} else {
    $courses = $courseObject->getCoursesByUser($userID);
}

// Escape text safely
function myCourseText($value) {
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

    <title>LUBI — My Courses</title>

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

    <main class="my-courses-page">

        <a href="courses.php" class="my-courses-back">
            ← Back to Courses
        </a>

        <!-- Page heading -->
        <div class="my-courses-heading">

            <span class="eyebrow">
                LUBI / YOUR LEARNING
            </span>

            <h1>
                My <em>Courses.</em>
            </h1>

            <p>
                Keep track of your beauty courses and
                continue developing your skills.
            </p>

        </div>

        <!-- Course count and browse button -->
        <div class="my-courses-toolbar">

            <span class="my-courses-count">
                <?php echo count($courses); ?>
                <?php echo count($courses) === 1 ? 'Course' : 'Courses'; ?>
            </span>

            <a href="courses.php" class="my-courses-button">
                Browse Courses
            </a>

        </div>

        <!-- Course list -->
        <?php if (!empty($courses)): ?>

            <div class="my-courses-grid">

                <?php foreach ($courses as $course): ?>

                    <article class="my-course-card">

                        <!-- Category -->
                        <span class="my-course-category">
                            <?php echo myCourseText($course['categoryName']); ?>
                        </span>

                        <!-- Course title -->
                        <h2>
                            <?php echo myCourseText($course['title']); ?>
                        </h2>

                        <!-- Professional -->
                        <p class="my-course-professional">
                            <strong>Professional:</strong>
                            <?php echo myCourseText($course['professionalName']); ?>
                        </p>

                        <!-- Description -->
                        <p class="my-course-description">
                            <?php echo nl2br(
                                myCourseText($course['description'])
                            ); ?>
                        </p>

                        <!-- View course -->
                        <div class="my-course-footer">

                            <a
                                href="course.php?courseID=<?php echo (int) $course['courseID']; ?>"
                                class="my-courses-button"
                            >
                                View Course
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <!-- Empty state -->
            <div class="my-courses-empty">

                <h2>No courses yet.</h2>

                <p>
                    <?php if ($_SESSION['userType'] === 'professional'): ?>
                        You haven't created any courses yet.
                        Create your first course to share your skills!
                    <?php else: ?>
                        You haven't enrolled in any courses yet.
                        Explore available courses and start learning!
                    <?php endif; ?>
                </p>

                <a href="courses.php" class="my-courses-button">
                    Explore Courses
                </a>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>
