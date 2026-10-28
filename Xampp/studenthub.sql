CREATE DATABASE IF NOT EXISTS studenthub;
USE studenthub;

CREATE TABLE IF NOT EXISTS students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    department VARCHAR(80) NOT NULL
);

CREATE TABLE IF NOT EXISTS events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(120) NOT NULL,
    event_date DATE NOT NULL,
    venue VARCHAR(120) NOT NULL
);

CREATE TABLE IF NOT EXISTS registrations (
    registration_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    event_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (student_id, event_id),
    CONSTRAINT fk_reg_student FOREIGN KEY (student_id)
        REFERENCES students(student_id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_event FOREIGN KEY (event_id)
        REFERENCES events(event_id) ON DELETE CASCADE
);

INSERT INTO students (full_name, email, department) VALUES
('Aarav Patel', 'aarav@example.com', 'Information Technology'),
('Diya Shah', 'diya@example.com', 'Computer Engineering')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO events (event_name, event_date, venue) VALUES
('Web Development Workshop', '2026-11-15', 'Computer Lab 1'),
('Coding Competition', '2026-11-20', 'Main Auditorium');

INSERT IGNORE INTO registrations (student_id, event_id) VALUES
(1, 1),
(2, 2);
