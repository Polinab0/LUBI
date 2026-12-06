
<?php

class Comment {

    private $dbCon;

    // Save the database connection inside the class
    public function __construct($dbCon) {
        $this->dbCon = $dbCon;
    }

    // Add a comment
    public function addComment($userID, $postID, $text) {

        $text = trim($text);

        // Check comment length
        if ($text === '' || mb_strlen($text) > 255) {
            return false;
        }

        $query = $this->dbCon->prepare(
            "INSERT INTO comment
            (text, userID, postID)
            VALUES
            (:text, :userID, :postID)"
        );

        $query->bindValue(':text', $text);
        $query->bindValue(':userID', $userID, PDO::PARAM_INT);
        $query->bindValue(':postID', $postID, PDO::PARAM_INT);

        return $query->execute();
    }

    // Get comments with pagination
    public function getComments($postID, $limit = 5, $offset = 0) {

        $query = $this->dbCon->prepare(
            "SELECT
                comment.commentID,
                comment.userID,
                comment.text,
                comment.createdAt,
                user.username
            FROM comment
            JOIN user
                ON comment.userID = user.userID
            WHERE comment.postID = :postID
            ORDER BY comment.createdAt DESC, comment.commentID DESC
            LIMIT :limit OFFSET :offset"
        );

        $query->bindValue(
            ':postID',
            $postID,
            PDO::PARAM_INT
        );

        $query->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $query->bindValue(
            ':offset',
            $offset,
            PDO::PARAM_INT
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get the number of comments for one post
    public function getCommentCount($postID) {

        $query = $this->dbCon->prepare(
            "SELECT COUNT(*) AS commentCount
            FROM comment
            WHERE postID = :postID"
        );

        $query->bindParam(':postID', $postID);
        $query->execute();

        $result = $query->fetch(PDO::FETCH_ASSOC);

        return $result['commentCount'];
    }

    // Get the latest comments
    public function getLatestComments($limit = 5) {

        $query = $this->dbCon->prepare(
            "SELECT
                comment.commentID,
                comment.text,
                comment.createdAt,
                comment.postID,
                user.username
            FROM comment
            JOIN user
                ON comment.userID = user.userID
            ORDER BY comment.createdAt DESC
            LIMIT :limit"
        );

        $query->bindValue(
            ':limit',
            $limit,
            PDO::PARAM_INT
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one comment by ID
    public function getCommentById($commentID) {

        $query = $this->dbCon->prepare(
            "SELECT
                commentID,
                userID,
                postID,
                text,
                createdAt
            FROM comment
            WHERE commentID = :commentID"
        );

        $query->bindValue(
            ':commentID',
            $commentID,
            PDO::PARAM_INT
        );

        $query->execute();

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Edit a comment
    // Only the owner can update their comment
    public function updateComment($commentID, $userID, $text) {

        $text = trim($text);

        // Check comment length
        if ($text === '' || mb_strlen($text) > 255) {
            return false;
        }

        $query = $this->dbCon->prepare(
            "UPDATE comment
            SET text = :text
            WHERE commentID = :commentID
            AND userID = :userID"
        );

        $query->bindValue(':text', $text);

        $query->bindValue(
            ':commentID',
            $commentID,
            PDO::PARAM_INT
        );

        $query->bindValue(
            ':userID',
            $userID,
            PDO::PARAM_INT
        );

        return $query->execute();
    }

    // Delete a comment
    // Only the owner can delete their comment
    public function deleteComment($commentID, $userID) {

        $query = $this->dbCon->prepare(
            "DELETE FROM comment
            WHERE commentID = :commentID
            AND userID = :userID"
        );

        $query->bindValue(
            ':commentID',
            $commentID,
            PDO::PARAM_INT
        );

        $query->bindValue(
            ':userID',
            $userID,
            PDO::PARAM_INT
        );

        return $query->execute();
    }

}
