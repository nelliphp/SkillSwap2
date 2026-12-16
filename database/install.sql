-- SkillSwap Final: safe separate local demonstration database. No DROP or DELETE.
CREATE DATABASE IF NOT EXISTS skillswap_final CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skillswap_final;
-- Fresh installation: create/select skillswap_final in phpMyAdmin first.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
 university VARCHAR(150), balance INT NOT NULL DEFAULT 100,
 role ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS categories (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS courses (
 id INT AUTO_INCREMENT PRIMARY KEY, tutor_id INT NOT NULL, category_id INT NOT NULL,
 title VARCHAR(150) NOT NULL, description TEXT NOT NULL,
 level ENUM('Beginner','Intermediate','Advanced') DEFAULT 'Beginner',
 duration INT DEFAULT 60, payment_type ENUM('coins','money') NOT NULL DEFAULT 'money',
 price DECIMAL(10,2) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (tutor_id) REFERENCES users(id), FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS bookings (
 id INT AUTO_INCREMENT PRIMARY KEY, student_id INT NOT NULL, course_id INT NOT NULL,
 lesson_date DATETIME NOT NULL, status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (student_id) REFERENCES users(id), FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS transactions (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, amount INT NOT NULL,
 description VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS reviews (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, course_id INT NOT NULL,
 rating INT NOT NULL, comment TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (course_id) REFERENCES courses(id),
 CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- MariaDB (XAMPP): add extended schema.
-- Adds new columns only. Existing users, password hashes and courses are preserved.
SET NAMES utf8mb4;
ALTER TABLE users ADD COLUMN IF NOT EXISTS active TINYINT NOT NULL DEFAULT 1;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio VARCHAR(500) NOT NULL DEFAULT '';
ALTER TABLE courses ADD COLUMN IF NOT EXISTS coin_price INT NOT NULL DEFAULT 50;
ALTER TABLE courses ADD COLUMN IF NOT EXISTS cash_price DECIMAL(10,2) NOT NULL DEFAULT 500.00;
ALTER TABLE courses ADD COLUMN IF NOT EXISTS visible TINYINT NOT NULL DEFAULT 1;
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS pay_method ENUM('coins','demo') NOT NULL DEFAULT 'demo';
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS coin_amount INT NOT NULL DEFAULT 0;
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS cash_amount DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_state ENUM('reserved','demo_paid','settled','refunded','legacy') NOT NULL DEFAULT 'legacy';
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS meeting_url VARCHAR(500) NOT NULL DEFAULT '';
ALTER TABLE reviews ADD COLUMN IF NOT EXISTS booking_id INT NULL;
ALTER TABLE reviews ADD COLUMN IF NOT EXISTS visible TINYINT NOT NULL DEFAULT 1;
CREATE UNIQUE INDEX IF NOT EXISTS uq_review_booking ON reviews(booking_id);
CREATE TABLE IF NOT EXISTS messages (
 id INT AUTO_INCREMENT PRIMARY KEY, sender_id INT NOT NULL, recipient_id INT NOT NULL,
 body TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, read_at DATETIME NULL,
 INDEX idx_chat (sender_id,recipient_id,id), INDEX idx_recipient (recipient_id,read_at),
 FOREIGN KEY (sender_id) REFERENCES users(id), FOREIGN KEY (recipient_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS favorites (
 user_id INT NOT NULL, course_id INT NOT NULL, PRIMARY KEY (user_id,course_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_log (
 id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT NOT NULL, action VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO categories(name) VALUES
 ('Mathematics'),('Programming'),('Languages'),('SMM'),('Design');
UPDATE courses SET category_id=(SELECT id FROM categories WHERE name='SMM')
 WHERE category_id=(SELECT id FROM categories WHERE name='Marketing');
-- Promote an account manually AFTER registration (replace with your own email):
-- UPDATE users SET role='admin' WHERE email='your-email@example.com';

-- Select existing skillswap_final database first. No DROP or deletion.
ALTER TABLE users MODIFY role ENUM('student','teacher','admin') NOT NULL DEFAULT 'student';
UPDATE users u SET role='teacher' WHERE role='student' AND EXISTS(SELECT 1 FROM courses c WHERE c.tutor_id=u.id);
CREATE TABLE IF NOT EXISTS video_rooms (
 room_key CHAR(64) PRIMARY KEY,
 course_id INT NOT NULL,
 lesson_date DATETIME NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS video_members (
 room_key CHAR(64) NOT NULL, peer CHAR(32) NOT NULL,
 user_id INT NOT NULL, last_seen DATETIME NOT NULL,
 PRIMARY KEY(room_key,peer),
 UNIQUE KEY uq_room_user(room_key,user_id),
 FOREIGN KEY(room_key) REFERENCES video_rooms(room_key) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS video_signals (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, room_key CHAR(64) NOT NULL,
 sender CHAR(32) NOT NULL, recipient CHAR(32) NOT NULL,
 kind ENUM('offer','answer','ice') NOT NULL, payload MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_room_recipient(room_key,recipient,id),
 FOREIGN KEY(room_key) REFERENCES video_rooms(room_key) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- OPTIONAL: sample data only. No real user information.
-- Demo data included in this complete installer.
-- Demo tutor and demo learner use password: Demo2026!
-- Remove demo accounts before putting this project on the internet.
START TRANSACTION;
INSERT IGNORE INTO users(full_name,email,password,university,balance) VALUES ('Aida Demo','tutor@example.test','$2y$12$nYtyA27TbCVHUeRIIH4f1eUuP4xamaCFUaBq1zeq0ZHxbUvSYioTa','Kyrgyz-Turkish Manas University',100);
INSERT INTO transactions(user_id,amount,description) SELECT id,100,'Welcome bonus' FROM users u WHERE email='tutor@example.test' AND NOT EXISTS(SELECT 1 FROM transactions t WHERE t.user_id=u.id AND t.description='Welcome bonus');
INSERT IGNORE INTO users(full_name,email,password,university,balance) VALUES ('Student Demo','student@example.test','$2y$12$nYtyA27TbCVHUeRIIH4f1eUuP4xamaCFUaBq1zeq0ZHxbUvSYioTa','Ala-Too International University',100);
INSERT INTO transactions(user_id,amount,description) SELECT id,100,'Welcome bonus' FROM users u WHERE email='student@example.test' AND NOT EXISTS(SELECT 1 FROM transactions t WHERE t.user_id=u.id AND t.description='Welcome bonus');
INSERT INTO courses(tutor_id,category_id,title,description,level,duration,payment_type,price,coin_price,cash_price) SELECT u.id,k.id,'Mathematics Basics','Limits, derivatives, integrals and practice for university exams.','Beginner',60,'money',0,50,500 FROM users u CROSS JOIN categories k WHERE u.email='tutor@example.test' AND k.name='Mathematics' AND NOT EXISTS(SELECT 1 FROM courses c WHERE c.tutor_id=u.id AND c.title='Mathematics Basics');
INSERT INTO courses(tutor_id,category_id,title,description,level,duration,payment_type,price,coin_price,cash_price) SELECT u.id,k.id,'Python for Beginners','Learn variables, loops, functions and problem solving.','Beginner',60,'money',0,50,500 FROM users u CROSS JOIN categories k WHERE u.email='tutor@example.test' AND k.name='Programming' AND NOT EXISTS(SELECT 1 FROM courses c WHERE c.tutor_id=u.id AND c.title='Python for Beginners');
INSERT INTO courses(tutor_id,category_id,title,description,level,duration,payment_type,price,coin_price,cash_price) SELECT u.id,k.id,'English for Beginners','Build confidence in speaking, everyday vocabulary and grammar.','Beginner',60,'money',0,50,500 FROM users u CROSS JOIN categories k WHERE u.email='tutor@example.test' AND k.name='Languages' AND NOT EXISTS(SELECT 1 FROM courses c WHERE c.tutor_id=u.id AND c.title='English for Beginners');
INSERT INTO courses(tutor_id,category_id,title,description,level,duration,payment_type,price,coin_price,cash_price) SELECT u.id,k.id,'SMM & Content Creation','Plan content, create visuals and develop a social media strategy.','Beginner',60,'money',0,50,500 FROM users u CROSS JOIN categories k WHERE u.email='tutor@example.test' AND k.name='SMM' AND NOT EXISTS(SELECT 1 FROM courses c WHERE c.tutor_id=u.id AND c.title='SMM & Content Creation');
INSERT INTO courses(tutor_id,category_id,title,description,level,duration,payment_type,price,coin_price,cash_price) SELECT u.id,k.id,'Graphic Design Basics','Explore typography, color, visual composition and branding.','Beginner',60,'money',0,50,500 FROM users u CROSS JOIN categories k WHERE u.email='tutor@example.test' AND k.name='Design' AND NOT EXISTS(SELECT 1 FROM courses c WHERE c.tutor_id=u.id AND c.title='Graphic Design Basics');
COMMIT;


-- Demonstration users only; all passwords are Demo2026!
START TRANSACTION;
INSERT IGNORE INTO users(full_name,email,password,university,role,balance) VALUES
 ('SkillSwap Admin','admin@example.test','$2y$12$nYtyA27TbCVHUeRIIH4f1eUuP4xamaCFUaBq1zeq0ZHxbUvSYioTa','SkillSwap','admin',100),
 ('Student Two','student2@example.test','$2y$12$nYtyA27TbCVHUeRIIH4f1eUuP4xamaCFUaBq1zeq0ZHxbUvSYioTa','Kyrgyz-Turkish Manas University','student',100),
 ('Temporary Student','delete@example.test','$2y$12$nYtyA27TbCVHUeRIIH4f1eUuP4xamaCFUaBq1zeq0ZHxbUvSYioTa','Demo University','student',100);
UPDATE users SET role='teacher' WHERE email='tutor@example.test';
INSERT INTO transactions(user_id,amount,description)
 SELECT u.id,100,'Welcome bonus' FROM users u WHERE u.email IN ('admin@example.test','student2@example.test','delete@example.test') AND NOT EXISTS(SELECT 1 FROM transactions t WHERE t.user_id=u.id AND t.description='Welcome bonus');
SET @demo_course=(SELECT c.id FROM courses c JOIN users u ON c.tutor_id=u.id WHERE u.email='tutor@example.test' AND c.title='Mathematics Basics' LIMIT 1);
SET @group_date=TIMESTAMP(CURDATE()+INTERVAL 1 DAY,'15:00:00');
INSERT INTO bookings(student_id,course_id,lesson_date,status,pay_method,coin_amount,cash_amount,payment_state)
 SELECT u.id,@demo_course,@group_date,'confirmed','demo',0,500,'demo_paid'
 FROM users u WHERE u.email IN ('student@example.test','student2@example.test')
 AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.student_id=u.id AND b.course_id=@demo_course);
COMMIT;

-- A finished demonstration lesson to make the review form immediately available.
SET @demo_program=(SELECT c.id FROM courses c JOIN users u ON c.tutor_id=u.id WHERE u.email='tutor@example.test' AND c.title='Python for Beginners' LIMIT 1);
INSERT INTO bookings(student_id,course_id,lesson_date,status,pay_method,coin_amount,cash_amount,payment_state)
 SELECT u.id,@demo_program,TIMESTAMP(CURDATE()-INTERVAL 1 DAY,'15:00:00'),'completed','demo',0,500,'settled'
 FROM users u WHERE u.email='student@example.test'
 AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.student_id=u.id AND b.course_id=@demo_program);
