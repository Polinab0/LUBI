<?php

class Course {

    private $dbCon;

    // Store the database connection
    public function __construct($dbCon) {
        $this->dbCon = $dbCon;
    }

    // Get all courses
    public function getAllCourses() {

        $query = $this->dbCon->prepare(
            "SELECT
                course.courseID,
                course.title,
                course.description,
                course.createdAt,
                course.startDate,
                course.endDate,
                course.professionalID,
                category.name AS categoryName,
                user.username AS professionalName
            FROM course
            INNER JOIN category
                ON course.categoryID = category.categoryID
            INNER JOIN user
                ON course.professionalID = user.userID
            ORDER BY course.createdAt DESC"
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one course
    public function getCourseById($courseID) {

        $query = $this->dbCon->prepare(
            "SELECT
                course.courseID,
                course.title,
                course.description,
                course.createdAt,
                course.startDate,
                course.endDate,
                course.professionalID,
                category.name AS categoryName,
                user.username AS professionalName
            FROM course
            INNER JOIN category
                ON course.categoryID = category.categoryID
            INNER JOIN user
                ON course.professionalID = user.userID
            WHERE course.courseID = :courseID"
        );

        $query->bindParam(
            ':courseID',
            $courseID,
            PDO::PARAM_INT
        );

        $query->execute();

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Create a new course
    public function createCourse(
        $title,
        $description,
        $professionalID,
        $categoryID
    ) {

        $query = $this->dbCon->prepare(
            "INSERT INTO course (
                title,
                description,
                professionalID,
                categoryID
            )
            VALUES (
                :title,
                :description,
                :professionalID,
                :categoryID
            )"
        );

        $query->execute([
            ':title' => $title,
            ':description' => $description,
            ':professionalID' => $professionalID,
            ':categoryID' => $categoryID
        ]);

        return $this->dbCon->lastInsertId();
    }

    // Enroll a user in a course
    public function enrollUser($userID, $courseID) {

        $query = $this->dbCon->prepare(
            "INSERT INTO course_enrollment (
                userID,
                courseID
            )
            VALUES (
                :userID,
                :courseID
            )"
        );

        $query->execute([
            ':userID' => $userID,
            ':courseID' => $courseID
        ]);
    }

    // Check if a user is already enrolled
    public function isUserEnrolled($userID, $courseID) {

        $query = $this->dbCon->prepare(
            "SELECT enrollmentID
             FROM course_enrollment
             WHERE userID = :userID
             AND courseID = :courseID"
        );

        $query->execute([
            ':userID' => $userID,
            ':courseID' => $courseID
        ]);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Get courses the user is enrolled in
    public function getCoursesByUser($userID) {

        $query = $this->dbCon->prepare(
            "SELECT
                course.courseID,
                course.title,
                course.description,
                course.createdAt,
                course.startDate,
                course.endDate,
                course.professionalID,
                category.name AS categoryName,
                user.username AS professionalName
            FROM course_enrollment
            INNER JOIN course
                ON course_enrollment.courseID = course.courseID
            INNER JOIN category
                ON course.categoryID = category.categoryID
            INNER JOIN user
                ON course.professionalID = user.userID
            WHERE course_enrollment.userID = :userID
            ORDER BY course_enrollment.enrolledAt DESC"
        );

        $query->execute([
            ':userID' => $userID
        ]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get courses created by a professional
    public function getCoursesByProfessional($professionalID) {

        $query = $this->dbCon->prepare(
            "SELECT
                course.courseID,
                course.title,
                course.description,
                course.createdAt,
                course.startDate,
                course.endDate,
                category.name AS categoryName,
                user.username AS professionalName
            FROM course
            INNER JOIN category
                ON course.categoryID = category.categoryID
            INNER JOIN user
                ON course.professionalID = user.userID
            WHERE course.professionalID = :professionalID
            ORDER BY course.createdAt DESC"
        );

        $query->bindValue(
            ':professionalID',
            $professionalID,
            PDO::PARAM_INT
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Remove a user from a course
    public function unenrollUser($userID, $courseID) {

        $query = $this->dbCon->prepare(
            "DELETE FROM course_enrollment
             WHERE userID = :userID
             AND courseID = :courseID"
        );

        $query->execute([
            ':userID' => $userID,
            ':courseID' => $courseID
        ]);
    }

    // Delete a course
    public function deleteCourse($courseID) {

        $this->dbCon->beginTransaction();

        try {

            $enrollmentQuery = $this->dbCon->prepare(
                "DELETE FROM course_enrollment
                 WHERE courseID = :courseID"
            );

            $enrollmentQuery->execute([
                ':courseID' => $courseID
            ]);

            $courseQuery = $this->dbCon->prepare(
                "DELETE FROM course
                 WHERE courseID = :courseID"
            );

            $courseQuery->execute([
                ':courseID' => $courseID
            ]);

            $this->dbCon->commit();

        } catch (Exception $e) {

            $this->dbCon->rollBack();

            throw $e;
        }
    }

    // Update a course
    public function updateCourse(
        $courseID,
        $title,
        $description,
        $categoryID
    ) {

        $query = $this->dbCon->prepare(
            "UPDATE course
             SET
                title = :title,
                description = :description,
                categoryID = :categoryID
             WHERE courseID = :courseID"
        );

        $query->execute([
            ':title' => $title,
            ':description' => $description,
            ':categoryID' => $categoryID,
            ':courseID' => $courseID
        ]);
    }

    // Count enrolled learners
    public function getEnrollmentCount($courseID) {

        $query = $this->dbCon->prepare(
            "SELECT COUNT(*)
             FROM course_enrollment
             WHERE courseID = :courseID"
        );

        $query->bindValue(
            ':courseID',
            $courseID,
            PDO::PARAM_INT
        );

        $query->execute();

        return $query->fetchColumn();
    }

    // Search courses by title, description and category
    public function searchCourses($search = '', $categoryID = null) {

        $sql = "SELECT
                    course.courseID,
                    course.title,
                    course.description,
                    course.createdAt,
                    course.startDate,
                    course.endDate,
                    course.professionalID,
                    category.name AS categoryName,
                    user.username AS professionalName
                FROM course
                INNER JOIN category
                    ON course.categoryID = category.categoryID
                INNER JOIN user
                    ON course.professionalID = user.userID
                WHERE 1 = 1";

        $params = [];

        if ($search !== '') {

            $sql .= " AND (
                course.title LIKE :searchTitle
                OR course.description LIKE :searchDescription
                OR user.username LIKE :searchProfessional
            )";

            $params[':searchTitle'] = '%' . $search . '%';
            $params[':searchDescription'] = '%' . $search . '%';
            $params[':searchProfessional'] = '%' . $search . '%';
        }

        if ($categoryID !== null) {

            $sql .= " AND course.categoryID = :categoryID";

            $params[':categoryID'] = $categoryID;
        }

        $sql .= " ORDER BY course.createdAt DESC";

        $query = $this->dbCon->prepare($sql);

        $query->execute($params);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}


    // Include session functions
    require_once "../includes/session.php";
    confirm_logged_in();

    // Connect to database
    require_once "../dbcon.php";

     $database = new Database();
     $dbCon = $database->connect();

     $courseObject = new Course($dbCon);

     $userID = $_SESSION['userID'];
     $userType = $_SESSION['userType'] ?? '';

// Get courses depending on user role
$courses = [];

if ($userType === 'learner') {
    $courses = $courseObject->getCoursesByUser($userID);
} elseif ($userType === 'professional') {
    $courses = $courseObject->getCoursesByProfessional($userID);
} elseif ($userType === 'admin') {
    $courses = $courseObject->getAllCourses();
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
    <link rel="stylesheet" href="../css/course.css?v=2">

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

                    <?php
                    // Determine course status based on dates
                      $today = date('Y-m-d');
                      $startDate = $course['startDate'] ?? null;
                      $endDate = $course['endDate'] ?? null;

                    if (empty($startDate) || empty($endDate)) {
                        $status = 'Not scheduled';
                      } elseif ($today < $startDate) {
                          $status = 'Upcoming';
                      } elseif ($today > $endDate) {
                          $status = 'Completed';
                      } else {
                          $status = 'In Progress';
                     }
                    ?>

                    <article class="my-course-card">

                        <!-- Category -->
                        <span class="my-course-category">
                            <?php echo myCourseText($course['categoryName']); ?>
                        </span>

                        <!-- Course title -->
                        <h2>
                            <?php echo myCourseText($course['title']); ?>
                        </h2>
                        <!-- Course status -->
                        <span class="course-status <?php echo strtolower(str_replace(' ', '-', $status)); ?>">
                           <?php echo myCourseText($status); ?>
                        </span>

                        <!-- Professional -->
                        <p class="my-course-professional">
                            <strong>Professional:</strong>
                            <?php echo myCourseText($course['professionalName']); ?>
                        </p>
                        <!-- Course dates -->
                        <p class="my-course-dates">
                            <strong>Start date:</strong>
                            <?php echo myCourseText($course['startDate'] ?? 'Not specified'); ?>
                        </p>

                        <p class="my-course-dates">
                            <strong>End date:</strong>
                            <?php echo myCourseText($course['endDate'] ?? 'Not specified'); ?>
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
                    You haven't enrolled in any courses yet.
                    Explore available courses and start learning!
                </p>

                <a href="courses.php" class="my-courses-button">
                    Explore Courses
                </a>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>

