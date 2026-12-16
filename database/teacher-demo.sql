-- Select skillswap_final first. Run queries separately to explain CRUD and relationships.
SELECT c.id, c.title, u.full_name AS tutor, k.name AS category
FROM courses c
JOIN users u ON c.tutor_id=u.id
JOIN categories k ON c.category_id=k.id;

SELECT b.id,c.title,u.full_name AS student,b.status,b.pay_method,b.coin_amount,b.cash_amount,b.payment_state
FROM bookings b JOIN courses c ON c.id=b.course_id JOIN users u ON u.id=b.student_id;

SELECT u.full_name,u.balance,COALESCE(SUM(t.amount),0) AS ledger_total
FROM users u LEFT JOIN transactions t ON u.id=t.user_id GROUP BY u.id,u.full_name,u.balance;

-- Demonstrate insert, update, select and delete with a temporary category.
-- Run the whole block; it leaves no permanent temporary record.
START TRANSACTION;
INSERT INTO categories(name) VALUES(CONCAT('Teacher demo ',UUID()));
SET @demo_id=LAST_INSERT_ID();
SELECT * FROM categories WHERE id=@demo_id;
UPDATE categories SET name=CONCAT('Teacher updated ',@demo_id) WHERE id=@demo_id;
SELECT * FROM categories WHERE id=@demo_id;
DELETE FROM categories WHERE id=@demo_id;
SELECT * FROM categories WHERE id=@demo_id;
COMMIT;

-- Demonstrate user CRUD safely in a transaction (no real user changes).
START TRANSACTION;
SET @test_email=CONCAT('sql-demo-',UUID(),'@example.test');
INSERT INTO users(full_name,email,password,university,role,balance)
VALUES ('SQL Test Student',@test_email,
 '$2y$12$nYtyA27TbCVHUeRIIH4f1eUuP4xamaCFUaBq1zeq0ZHxbUvSYioTa',
 'Demo University','student',100);
SET @test_user=LAST_INSERT_ID();
SELECT id,full_name,email,role,balance FROM users WHERE id=@test_user;
UPDATE users SET full_name='SQL Updated Student',balance=150 WHERE id=@test_user;
SELECT id,full_name,email,role,balance FROM users WHERE id=@test_user;
DELETE FROM users WHERE id=@test_user;
SELECT id,full_name,email,role,balance FROM users WHERE id=@test_user;
ROLLBACK;
