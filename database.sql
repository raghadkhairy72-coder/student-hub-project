CREATE DATABASE IF NOT EXISTS student_hub CHARACTER SET utf8mb4;
USE student_hub;
DROP TABLE IF EXISTS deadlines, resources, messages, users;
CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, email VARCHAR(100) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL);
CREATE TABLE deadlines (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(80) NOT NULL, due_date DATE NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE resources (id INT AUTO_INCREMENT PRIMARY KEY, category VARCHAR(60) NOT NULL, title VARCHAR(80) NOT NULL, description VARCHAR(255) NOT NULL, url VARCHAR(255) NOT NULL);
CREATE TABLE messages (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, email VARCHAR(100) NOT NULL, topic VARCHAR(40) NOT NULL, message TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
INSERT INTO resources (category, title, description, url) VALUES
('Free courses','freeCodeCamp','Free lessons and projects on HTML, CSS and JavaScript.','https://www.freecodecamp.org'),
('Free courses','Khan Academy','Video lessons and practice for mathematics and science.','https://www.khanacademy.org'),
('Free courses','Coursera','University courses; many can be audited for free.','https://www.coursera.org'),
('Reference tools','MDN Web Docs','The standard reference for HTML, CSS and browser features.','https://developer.mozilla.org'),
('Reference tools','W3C Validator','Check that your HTML has a correct structure.','https://validator.w3.org'),
('Reference tools','Can I use','See which browsers support a CSS or HTML feature.','https://caniuse.com'),
('Recommended study materials','Notes','A notebook or notes app for each course.','planner.html'),
('Recommended study materials','Past papers','Past exam papers from your department.','contact.html'),
('Recommended study materials','Course texts','Your textbook and lecture slides.','login.html');
-- Demo account: demo@example.com / Demo1234
INSERT INTO users (id, name, email, password_hash) VALUES (1,'Demo Student','demo@example.com','$2y$10$BKzWujvf.42/HccqqhFtdufwHs5CdEfe62Qtj6uG6VkM3GDUO5z12');
INSERT INTO deadlines (user_id, title, due_date) VALUES (1,'HTML & CSS project','2026-12-27'),(1,'Networks quiz','2026-12-29'),(1,'Mathematics problem set','2026-12-31');
