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
                course.professionalID,
                course.startDate,
                course.endDate,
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
                course.professionalID,
                course.startDate,
                course.endDate,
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
      $categoryID,
      $startDate,
      $endDate
    ) {

    $query = $this->dbCon->prepare(
        "INSERT INTO course (
            title,
            description,
            professionalID,
            categoryID,
            startDate,
            endDate
        )
        VALUES (
            :title,
            :description,
            :professionalID,
            :categoryID,
            :startDate,
            :endDate
        )"
    );

    $query->execute([
        ':title' => $title,
        ':description' => $description,
        ':professionalID' => $professionalID,
        ':categoryID' => $categoryID,
        ':startDate' => $startDate,
        ':endDate' => $endDate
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
                course.professionalID,
                course.startDate,
                course.endDate,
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
                category.name AS categoryName,
                course.startDate,
                course.endDate
            FROM course
            INNER JOIN category
                ON course.categoryID = category.categoryID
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
      $categoryID,
      $startDate,
      $endDate
    ) {

    $query = $this->dbCon->prepare(
        "UPDATE course
         SET
            title = :title,
            description = :description,
            categoryID = :categoryID,
            startDate = :startDate,
            endDate = :endDate
         WHERE courseID = :courseID"
    );

    $query->execute([
        ':title' => $title,
        ':description' => $description,
        ':categoryID' => $categoryID,
        ':startDate' => $startDate,
        ':endDate' => $endDate,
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
                    course.professionalID,
                    course.startDate,
                    course.endDate,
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

    // Move finished enrolled courses to completed_course
public function updateCompletedCourses($userID) {

    $query = $this->dbCon->prepare(
        "INSERT IGNORE INTO completed_course (
            userID,
            courseID,
            completionDate
        )
        SELECT
            course_enrollment.userID,
            course_enrollment.courseID,
            course.endDate
        FROM course_enrollment
        INNER JOIN course
            ON course_enrollment.courseID = course.courseID
        WHERE course_enrollment.userID = :userID
        AND course.endDate IS NOT NULL
        AND course.endDate < CURDATE()"
    );

    $query->execute([
        ':userID' => $userID
    ]);
}

// Get completed courses for a user
public function getCompletedCourses($userID) {

    $query = $this->dbCon->prepare(
        "SELECT
            course.courseID,
            course.title,
            course.description,
            course.startDate,
            course.endDate,
            completed_course.completionDate,
            category.name AS categoryName,
            user.username AS professionalName
        FROM completed_course
        INNER JOIN course
            ON completed_course.courseID = course.courseID
        INNER JOIN category
            ON course.categoryID = category.categoryID
        INNER JOIN user
            ON course.professionalID = user.userID
        WHERE completed_course.userID = :userID
        ORDER BY completed_course.completionDate DESC"
    );

    $query->execute([
        ':userID' => $userID
    ]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

}
