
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

// Get all courses
$courseObject = new Course($dbCon);
$courses = $courseObject->getAllCourses();

// Get search and category filters from URL
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

// Collect available categories
$categories = [];

foreach ($courses as $course) {
    $categoryName = $course['categoryName'] ?? '';

    if ($categoryName !== '' && !in_array($categoryName, $categories, true)) {
        $categories[] = $categoryName;
    }
}

sort($categories);

// Filter courses
$filteredCourses = [];

foreach ($courses as $course) {
    $title = $course['title'] ?? '';
    $description = $course['description'] ?? '';
    $professional = $course['professionalName'] ?? '';
    $courseCategory = $course['categoryName'] ?? '';

    $matchesSearch = (
        $search === ''
        || stripos($title, $search) !== false
        || stripos($description, $search) !== false
        || stripos($professional, $search) !== false
    );

    $matchesCategory = (
        $category === ''
        || $courseCategory === $category
    );

    if ($matchesSearch && $matchesCategory) {
        $filteredCourses[] = $course;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUBI - Courses</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/course.css?v=<?php echo filemtime(__DIR__ . '/../css/course.css'); ?>">

</head>

<body>

    <nav class="lubi-nav">

        <a href="../index.php" class="lubi-logo">
            LUBI<span>.</span>
        </a>

        <div class="lubi-links">
            <a href="../index.php">Home</a>
            <a href="courses.php">Courses</a>
            <a href="../profile/saved.php">Saved Posts</a>
            <a href="../profile/profile.php">My Profile</a>

            <?php if (($_SESSION['userType'] ?? '') === 'admin') { ?>
                <a href="../admin/admin.php">Admin Panel</a>
            <?php } ?>
        </div>

        <a href="../auth/logout.php" class="logout-btn">
            Logout
        </a>

    </nav>

    <main class="courses-page">

        <a href="../index.php" class="back-link">
            &larr; Back to Home
        </a>

        <p class="eyebrow">LUBI / LEARN & GROW</p>

        <h1>Explore <em>Courses.</em></h1>

        <p class="subtitle">
            Discover beauty courses, develop your skills,
            and learn from professionals.
        </p>

        <div class="course-actions">

            <a href="myCourses.php" class="btn btn-light">
                My Courses
            </a>

            <?php if (
                ($_SESSION['userType'] ?? '') === 'professional'
                || ($_SESSION['userType'] ?? '') === 'admin'
            ) { ?>

                <a href="createCourse.php" class="btn">
                    + Create Course
                </a>

            <?php } ?>

        </div>

        <!-- Course search and filters -->

        <form method="get" action="courses.php" class="course-filters">

            <input
                type="search"
                name="search"
                placeholder="Search courses..."
                aria-label="Search courses"
                value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
            >

            <select name="category" aria-label="Filter by category">

                <option value="">All Categories</option>

                <?php foreach ($categories as $categoryName) { ?>

                    <option
                        value="<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if ($category === $categoryName) echo 'selected'; ?>
                    >
                        <?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>
                    </option>

                <?php } ?>

            </select>

            <button type="submit" class="btn">
                Search
            </button>

        </form>

        <?php if ($search !== '' || $category !== '') { ?>

            <a href="courses.php" class="clear-filters">
                Clear Filters
            </a>

        <?php } ?>

        <p class="filter-results">
            <?php echo count($filteredCourses); ?>
            course(s) found
        </p>

        <?php if (!empty($filteredCourses)) { ?>

            <div class="course-grid">

                <?php foreach ($filteredCourses as $course) { ?>

                    <article class="course-card">

                        <span class="course-category">
                            <?php echo htmlspecialchars(
                                $course['categoryName'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </span>

                        <h2>
                            <?php echo htmlspecialchars(
                                $course['title'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </h2>

                        <p class="professional">
                            By
                            <?php echo htmlspecialchars(
                                $course['professionalName'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </p>

                        <p class="description">
                            <?php echo nl2br(htmlspecialchars(
                                $course['description'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            )); ?>
                        </p>

                        <div class="card-footer">

                            <a
                                href="course.php?courseID=<?php echo (int) $course['courseID']; ?>"
                                class="btn"
                            >
                                View Course
                            </a>

                        </div>

                    </article>

                <?php } ?>

            </div>

        <?php } else { ?>

            <div class="empty-state">

                <?php if ($search !== '' || $category !== '') { ?>

                    <h2>No matching courses found.</h2>

                    <p>
                        Try another search or choose a different category.
                    </p>

                    <a href="courses.php" class="btn">
                        Show All Courses
                    </a>

                <?php } else { ?>

                    <h2>No courses available yet.</h2>

                    <p>
                        New beauty courses will appear here
                        when professionals create them.
                    </p>

                    <?php if (
                        ($_SESSION['userType'] ?? '') === 'professional'
                        || ($_SESSION['userType'] ?? '') === 'admin'
                    ) { ?>

                        <a href="createCourse.php" class="btn">
                            Create Your First Course
                        </a>

                    <?php } ?>

                <?php } ?>

            </div>

        <?php } ?>

    </main>

</body>
</html>
