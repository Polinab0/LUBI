
<?php

class Report {

    private $dbCon;

    public function __construct($dbCon) {
        $this->dbCon = $dbCon;
    }

    // Report a post
    public function addReport($userID, $postID, $reason) {

        $reason = trim($reason);

        if ($reason === '' || strlen($reason) > 255) {
            return false;
        }

        // Check if user already reported this post
        $query = $this->dbCon->prepare(
            "SELECT reportID FROM post_report
             WHERE userID = :userID AND postID = :postID"
        );

        $query->execute([
            ':userID' => $userID,
            ':postID' => $postID
        ]);

        if ($query->fetch()) {
            return false;
        }

        // Save report
        $query = $this->dbCon->prepare(
            "INSERT INTO post_report (userID, postID, reason)
             VALUES (:userID, :postID, :reason)"
        );

        return $query->execute([
            ':userID' => $userID,
            ':postID' => $postID,
            ':reason' => $reason
        ]);
    }

    // Get all reports for admin
    public function getReports() {

        $query = $this->dbCon->prepare(
            "SELECT post_report.*, user.username
             FROM post_report
             JOIN user ON post_report.userID = user.userID
             ORDER BY post_report.createdAt DESC"
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Update report status
    public function updateStatus($reportID, $status) {

        $allowedStatuses = ['Pending', 'Reviewed', 'Dismissed'];

        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $query = $this->dbCon->prepare(
            "UPDATE post_report
             SET status = :status
             WHERE reportID = :reportID"
        );

        return $query->execute([
            ':status' => $status,
            ':reportID' => $reportID
        ]);
    }
}
