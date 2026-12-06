
<?php

class User {

    private $dbCon;

    // Save the database connection inside the class
    public function __construct($dbCon) {
        $this->dbCon = $dbCon;
    }


    // Create a new user
    public function register(
        $userType,
        $username,
        $password,
        $email,
        $city,
        $bio
    ) {

        // Hash the password before saving it in the database
        $hashedPassword = password_hash(
            $password,
            PASSWORD_BCRYPT
        );

        // Prepare the SQL query
        $query = $this->dbCon->prepare(
            "INSERT INTO user
            (userType, username, password, email, city, bio)
            VALUES
            (:userType, :username, :password, :email, :city, :bio)"
        );

        // Bind the values to the SQL placeholders
        $query->bindParam(':userType', $userType);
        $query->bindParam(':username', $username);
        $query->bindParam(':password', $hashedPassword);
        $query->bindParam(':email', $email);
        $query->bindParam(':city', $city);
        $query->bindParam(':bio', $bio);

        // Execute the query
        return $query->execute();
    }


    // Login a user with email and password
    public function login(
        $email,
        $password
    ) {

        // Find the user by email
        $query = $this->dbCon->prepare(
            "SELECT * FROM user
            WHERE email = :email"
        );

        // Bind the email
        $query->bindParam(':email', $email);

        // Execute the query
        $query->execute();

        // Get the user
        $foundUser = $query->fetch(PDO::FETCH_ASSOC);

        // Check if the user exists
        if ($foundUser) {

            // Check if the user is blocked
            if ($foundUser['isBlocked'] == 1) {
                return false;
            }

            // Check if the password is correct
            if (password_verify(
                $password,
                $foundUser['password']
            )) {

                return $foundUser;
            }
        }

        // Return false if login failed
        return false;
    }


    // Get one user by ID
    public function getUserById($userID) {

        // Prepare the SQL query
        $query = $this->dbCon->prepare(
            "SELECT
                userID,
                userType,
                username,
                email,
                city,
                bio
            FROM user
            WHERE userID = :userID"
        );

        // Bind the user ID
        $query->bindParam(':userID', $userID);

        // Execute the query
        $query->execute();

        // Return the user
        return $query->fetch(PDO::FETCH_ASSOC);
    }


    // Update user profile information
    public function updateProfile(
        $userID,
        $username,
        $email,
        $city,
        $bio
    ) {

        // Prepare the SQL query
        $query = $this->dbCon->prepare(
            "UPDATE user
            SET
                username = :username,
                email = :email,
                city = :city,
                bio = :bio
            WHERE userID = :userID"
        );

        // Bind the values
        $query->bindParam(':username', $username);
        $query->bindParam(':email', $email);
        $query->bindParam(':city', $city);
        $query->bindParam(':bio', $bio);
        $query->bindParam(':userID', $userID);

        // Execute the query
        return $query->execute();
    }


    // Count all users
    public function countUsers() {

        $query = $this->dbCon->prepare(
            "SELECT COUNT(*) FROM user"
        );

        $query->execute();

        return $query->fetchColumn();
    }


    // Get all users
    public function getAllUsers() {

        $query = $this->dbCon->prepare(
            "SELECT userID, userType, username, email, city, isBlocked
             FROM user"
        );

        $query->execute();

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }


    // Update blocked status
    public function setBlockedStatus(
        $userID,
        $isBlocked
    ) {

        $query = $this->dbCon->prepare(
            "UPDATE user
             SET isBlocked = :isBlocked
             WHERE userID = :userID
             AND userType != 'admin'"
        );

        $query->bindValue(
            ':isBlocked',
            $isBlocked,
            PDO::PARAM_INT
        );

        $query->bindValue(
            ':userID',
            $userID,
            PDO::PARAM_INT
        );

        return $query->execute();
    }


    // Follow another user
    public function followUser($followerID, $followingID) {

        // Users cannot follow themselves
        if ($followerID == $followingID) {
            return false;
        }

        // Prevent duplicate follows
        if ($this->isFollowing($followerID, $followingID)) {
            return false;
        }

        $query = $this->dbCon->prepare(
            "INSERT INTO follow (followerID, followingID)
             VALUES (:followerID, :followingID)"
        );

        return $query->execute([
            ':followerID' => $followerID,
            ':followingID' => $followingID
        ]);
    }


    // Unfollow a user
    public function unfollowUser($followerID, $followingID) {

        $query = $this->dbCon->prepare(
            "DELETE FROM follow
             WHERE followerID = :followerID
             AND followingID = :followingID"
        );

        return $query->execute([
            ':followerID' => $followerID,
            ':followingID' => $followingID
        ]);
    }


    // Check if a user is following another user
    public function isFollowing($followerID, $followingID) {

        $query = $this->dbCon->prepare(
            "SELECT followerID FROM follow
             WHERE followerID = :followerID
             AND followingID = :followingID"
        );

        $query->execute([
            ':followerID' => $followerID,
            ':followingID' => $followingID
        ]);

        return $query->fetch(PDO::FETCH_ASSOC) !== false;
    }

}
