PRACTICAL 8 - STUDENTHUB MYSQL + PHP PDO

FILES
- studenthub.sql: creates database, tables, relationships, and sample data
- db.php: reusable PDO connection
- test_connection.php: tests connection and a prepared SELECT query

HOW TO RUN
1. Start Apache and MySQL in XAMPP.
2. Open http://localhost/phpmyadmin
3. Click Import, choose studenthub.sql, then click Import/Go.
4. Copy the practical8_studenthub folder into C:\xampp\htdocs\
5. Open http://localhost/practical8_studenthub/test_connection.php

EXPECTED RESULT
You should see "Database connected successfully using PHP PDO!" and a sample registration table.

XAMPP DEFAULT
The files use MySQL username root and an empty password, which is the common default in local XAMPP.
If you changed your MySQL password, update db.php.

SCREENSHOTS TO SUBMIT
1. phpMyAdmin showing studenthub database and its three tables.
2. Open students/events/registrations tables showing sample records.
3. Browser showing successful PDO connection and prepared statement result.

NOTE
This is a local lab example. For a deployed application, use a dedicated database user and keep credentials out of public source control.
