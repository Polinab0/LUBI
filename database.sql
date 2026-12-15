
-- Create the LUBI database
CREATE DATABASE IF NOT EXISTS LUBI;

-- Select the LUBI database
USE LUBI;


-- Create the user table
CREATE TABLE user (
    userID INT NOT NULL AUTO_INCREMENT,
    userType VARCHAR(50) NOT NULL,
    username VARCHAR(80) NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    city VARCHAR(100),
    bio VARCHAR(500),
    isBlocked TINYINT(1) NOT NULL DEFAULT 0,

    PRIMARY KEY (userID)
) ENGINE=InnoDB;


-- Create the category table
CREATE TABLE category (
    categoryID INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,

    PRIMARY KEY (categoryID)
) ENGINE=InnoDB;


-- Create the post table
CREATE TABLE post (
    postID INT NOT NULL AUTO_INCREMENT,
    caption VARCHAR(255),
    isFeatured TINYINT(1) NOT NULL DEFAULT 0,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    userID INT NOT NULL,
    categoryID INT NOT NULL,

    PRIMARY KEY (postID),

    FOREIGN KEY (userID)
        REFERENCES user(userID),

    FOREIGN KEY (categoryID)
        REFERENCES category(categoryID)
) ENGINE=InnoDB;


-- Create the media table
CREATE TABLE media (
    mediaID INT NOT NULL AUTO_INCREMENT,
    file VARCHAR(255) NOT NULL,
    type VARCHAR(50) NOT NULL,
    postID INT NOT NULL,

    PRIMARY KEY (mediaID),

    FOREIGN KEY (postID)
        REFERENCES post(postID)
) ENGINE=InnoDB;


-- Create the comment table
CREATE TABLE comment (
    commentID INT NOT NULL AUTO_INCREMENT,
    text VARCHAR(255) NOT NULL,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    userID INT NOT NULL,
    postID INT NOT NULL,

    PRIMARY KEY (commentID),

    FOREIGN KEY (userID)
        REFERENCES user(userID),

    FOREIGN KEY (postID)
        REFERENCES post(postID)
) ENGINE=InnoDB;


-- Create the post_like table
CREATE TABLE post_like (
    userID INT NOT NULL,
    postID INT NOT NULL,

    PRIMARY KEY (userID, postID),

    FOREIGN KEY (userID)
        REFERENCES user(userID),

    FOREIGN KEY (postID)
        REFERENCES post(postID)
) ENGINE=InnoDB;


-- Create the saved_post table
CREATE TABLE saved_post (
    userID INT NOT NULL,
    postID INT NOT NULL,
    savedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (userID, postID),

    FOREIGN KEY (userID)
        REFERENCES user(userID),

    FOREIGN KEY (postID)
        REFERENCES post(postID)
) ENGINE=InnoDB;


-- Create the follow table
CREATE TABLE follow (
    followerID INT NOT NULL,
    followingID INT NOT NULL,

    PRIMARY KEY (followerID, followingID),

    FOREIGN KEY (followerID)
        REFERENCES user(userID),

    FOREIGN KEY (followingID)
        REFERENCES user(userID)
) ENGINE=InnoDB;


-- Create the course table
CREATE TABLE course (
    courseID INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    professionalID INT NOT NULL,
    categoryID INT NOT NULL,

    PRIMARY KEY (courseID),

    FOREIGN KEY (professionalID)
        REFERENCES user(userID),

    FOREIGN KEY (categoryID)
        REFERENCES category(categoryID)
) ENGINE=InnoDB;


-- Create the course_enrollment table
CREATE TABLE course_enrollment (
    enrollmentID INT NOT NULL AUTO_INCREMENT,
    userID INT NOT NULL,
    courseID INT NOT NULL,
    enrolledAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (enrollmentID),

    UNIQUE (userID, courseID),

    FOREIGN KEY (userID)
        REFERENCES user(userID),

    FOREIGN KEY (courseID)
        REFERENCES course(courseID)
) ENGINE=InnoDB;


-- Create the post_report table
CREATE TABLE post_report (
    reportID INT NOT NULL AUTO_INCREMENT,
    postID INT NOT NULL,
    userID INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (reportID),

    UNIQUE (userID, postID),

    FOREIGN KEY (postID)
        REFERENCES post(postID)
        ON DELETE CASCADE,

    FOREIGN KEY (userID)
        REFERENCES user(userID)
) ENGINE=InnoDB;


-- Insert default categories
INSERT INTO category (name)
VALUES
('Makeup'),
('Nails'),
('Hair'),
('Brows & Lashes'),
('Skincare');


-- Create a view showing courses and enrollment counts
CREATE OR REPLACE VIEW course_overview AS
SELECT
    c.courseID,
    c.title,
    c.description,
    c.createdAt,
    c.professionalID,
    u.username AS professionalName,
    cat.name AS categoryName,
    COUNT(ce.enrollmentID) AS enrollmentCount
FROM course AS c
JOIN user AS u
    ON c.professionalID = u.userID
JOIN category AS cat
    ON c.categoryID = cat.categoryID
LEFT JOIN course_enrollment AS ce
    ON c.courseID = ce.courseID
GROUP BY
    c.courseID,
    c.title,
    c.description,
    c.createdAt,
    c.professionalID,
    u.username,
    cat.name;


-- Prevent professionals and admins from enrolling in courses
-- Only learners can enroll

DELIMITER $$

CREATE TRIGGER check_learner_enrollment
BEFORE INSERT ON course_enrollment
FOR EACH ROW
BEGIN
    DECLARE learnerCount INT DEFAULT 0;

    -- Check whether the user is a learner
    SELECT COUNT(*)
    INTO learnerCount
    FROM user
    WHERE userID = NEW.userID
      AND userType = 'learner';

    -- Stop enrollment if the user is not a learner
    IF learnerCount = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Only learners can enroll in courses.';
    END IF;
END$$

DELIMITER ;


-- Create the website settings table
CREATE TABLE IF NOT EXISTS site_settings (
    settingID INT AUTO_INCREMENT PRIMARY KEY,
    description TEXT NOT NULL,
    rules TEXT NOT NULL,
    contactEmail VARCHAR(100) NOT NULL,
    accentColor VARCHAR(7) NOT NULL DEFAULT '#A8B86A'
) ENGINE=InnoDB;


-- Insert default website settings
INSERT INTO site_settings (
    settingID,
    description,
    rules,
    contactEmail,
    accentColor
)
VALUES (
    1,
    'LUBI is a beauty platform where creators and learners can share work, discover inspiration and develop their skills in makeup, nails, hair, brows, lashes and skincare.',
    'Respect other users. Share appropriate beauty-related content. Do not post offensive or harmful material.',
    'contact@example.com',
    '#A8B86A'
)
ON DUPLICATE KEY UPDATE settingID = settingID;
