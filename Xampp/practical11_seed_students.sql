USE studenthub;

-- Adds sample records without deleting existing students.
INSERT INTO students (full_name, email, department) VALUES
('Meera Desai','meera.desai@gmail.com','Computer Engineering'),
('Rohan Mehta','rohan.mehta@gmail.com','Information Technology'),
('Anaya Joshi','anaya.joshi@gmail.com','Computer Engineering'),
('Vivaan Shah','vivaan.shah@gmail.com','Information Technology'),
('Ishita Patel','ishita.patel@gmail.com','Electronics'),
('Krish Trivedi','krish.trivedi@gmail.com','Computer Engineering'),
('Sara Amin','sara.amin@gmail.com','Information Technology'),
('Dev Malhotra','dev.malhotra@gmail.com','Mechanical Engineering'),
('Kiara Dave','kiara.dave@gmail.com','Computer Engineering'),
('Arjun Parmar','arjun.parmar@gmail.com','Information Technology'),
('Mahi Vyas','mahi.vyas@gmail.com','Civil Engineering'),
('Reyansh Soni','reyansh.soni@gmail.com','Computer Engineering'),
('Aadhya Shah','aadhya.shah@gmail.com','Information Technology'),
('Dhruv Patel','dhruv.patel@gmail.com','Electronics'),
('Myra Kapoor','myra.kapoor@gmail.com','Computer Engineering'),
('Kabir Gandhi','kabir.gandhi@gmail.com','Information Technology'),
('Pari Thakkar','pari.thakkar@gmail.com','Civil Engineering'),
('Atharv Joshi','atharv.joshi@gmail.com','Computer Engineering'),
('Navya Mehta','navya.mehta@gmail.com','Information Technology'),
('Yug Desai','yug.desai@gmail.com','Mechanical Engineering')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), department = VALUES(department);
