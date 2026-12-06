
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

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f8f8f5;
            color: #252820;
            font-family: Arial, sans-serif;
        }

        .lubi-nav {
            display: flex;
            align-items: center;
            gap: 45px;
            padding: 25px 4%;
            border-bottom: 1px solid #e5e5df;
            flex-wrap: wrap;
        }

        .lubi-logo {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -2px;
            text-decoration: none;
            color: #252820;
        }

        .lubi-logo span {
            color: #a9b795;
        }

        .lubi-links {
            display: flex;
            align-items: center;
            gap: 35px;
            flex-wrap: wrap;
        }

        .lubi-links a {
            color: #74776e;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .lubi-links a:hover {
            color: #252820;
        }

        .logout-btn {
            margin-left: auto;
            padding: 15px 25px;
            background: #252820;
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .courses-page {
            max-width: 1100px;
            margin: 75px auto;
            padding: 0 25px;
        }

        .back-link {
            color: #50574b;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .eyebrow {
            margin-top: 45px;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        h1 {
            font-size: clamp(45px, 6vw, 70px);
            font-weight: 500;
            letter-spacing: -4px;
            margin: 20px 0;
        }

        h1 em {
            font-family: Georgia, serif;
            font-weight: normal;
        }

        .subtitle {
            color: #777b70;
            font-size: 16px;
            margin-bottom: 35px;
        }

        .course-actions {
            display: flex;
            gap: 12px;
            margin-bottom: 35px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 15px 24px;
            background: #252820;
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-light {
            background: #e8eddf;
            color: #252820;
        }

        /* Search and category filters */

        .course-filters {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .course-filters input,
        .course-filters select {
            padding: 15px;
            border: 1px solid #d8dbd2;
            background: white;
            color: #252820;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }

        .course-filters input {
            flex: 2;
            min-width: 200px;
        }

        .course-filters select {
            flex: 1;
            min-width: 180px;
        }

        .filter-results {
            color: #777b70;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .clear-filters {
            display: inline-block;
            color: #50574b;
            font-size: 13px;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 30px;
        }

        .course-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
        }

        .course-card {
            background: white;
            border: 1px solid #e4e5de;
            padding: 35px;
        }

        .course-category {
            display: inline-block;
            padding: 10px 16px;
            background: #e8eddf;
            color: #454d3c;
            font-size: 12px;
            font-weight: bold;
        }

        .course-card h2 {
            font-size: 27px;
            margin: 25px 0 12px;
            letter-spacing: -1px;
        }

        .professional {
            color: #777b70;
            font-size: 14px;
        }

        .description {
            color: #55594f;
            line-height: 1.7;
            margin: 22px 0;
            overflow-wrap: anywhere;
        }

        .card-footer {
            border-top: 1px solid #e5e5df;
            padding-top: 22px;
            margin-top: 25px;
        }

        .empty-state {
            background: #e9ece3;
            padding: 55px;
            text-align: center;
        }

        .empty-state h2 {
            font-size: 28px;
            margin-bottom: 12px;
        }

        .empty-state p {
            color: #74776e;
            margin-bottom: 25px;
        }

        @media (max-width: 700px) {
            .course-grid {
                grid-template-columns: 1fr;
            }

            .courses-page {
                margin-top: 40px;
            }

            h1 {
                letter-spacing: -2px;
            }

            .logout-btn {
                margin-left: 0;
            }

            .course-filters {
                flex-direction: column;
            }

            .course-filters input,
            .course-filters select,
            .course-filters button {
                width: 100%;
            }
        }
    </style>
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
