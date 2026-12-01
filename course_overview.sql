
CREATE OR REPLACE VIEW course_overview AS
SELECT
    c.courseID,
    c.title,
    c.description,
    c.createdAt,
    u.username AS professionalName,
    cat.name AS categoryName
FROM course AS c
JOIN `user` AS u
    ON c.professionalID = u.userID
JOIN category AS cat
    ON c.categoryID = cat.categoryID;
