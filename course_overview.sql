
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
