-- init.sql

DROP DATABASE IF EXISTS movie_review_db;
CREATE DATABASE movie_review_db;
USE movie_review_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  display_title VARCHAR(50)
);

CREATE TABLE movies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  genre VARCHAR(255),
  release_year INT,
  director VARCHAR(255),
  synopsis TEXT,
  runtime_minutes INT,
  language VARCHAR(100),
  critic_consensus TEXT,
  visual_fidelity_score DECIMAL(3,1),
  poster_path VARCHAR(512),
  backdrop_path VARCHAR(512),
  trailer_url VARCHAR(512),
  image_path VARCHAR(512)
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  movie_id INT NOT NULL,
  rating INT NOT NULL,
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_reviews_movie FOREIGN KEY (movie_id)
    REFERENCES movies(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

INSERT INTO users (name, email, password, role)
VALUES ('Admin', 'admin@best4last.com', '123456', 'admin');

INSERT INTO movies (title, genre, release_year, director, synopsis, runtime_minutes, language, critic_consensus, visual_fidelity_score, poster_path, backdrop_path, trailer_url, image_path)
VALUES
  ('Interstellar', 'Sci-Fi', 2014, 'Christopher Nolan', 'A team of explorers travel through a wormhole in space in an attempt to ensure humanity\'s survival as Earth becomes uninhabitable.', 169, 'English', 'A sweeping, emotionally grounded space odyssey that turns theoretical science into human-scale stakes.', 9.4, 'images/movie_bg/interstellar.jpg', NULL, NULL, 'images/movie_bg/interstellar.jpg'),
  ('Project Hail Mary', 'Sci-Fi', 2026, 'Andy Weir', 'An astronaut wakes up alone on a spaceship, light-years from home, with no memory of how he got there—and must complete a desperate mission to save Earth.', 160, 'English', 'A sharp, funny, and nerve-tight survival mystery that makes problem-solving as thrilling as any action set piece.', 9.0, 'images/movie_bg/project_hail_mary.jpg', NULL, NULL, 'images/movie_bg/project_hail_mary.jpg'),
  ('The God Father', 'Crime', 1972, 'Francis Ford Coppola', 'The aging patriarch of an organized crime dynasty transfers control of his clandestine empire to his reluctant son, setting off a chain of loyalty, betrayal, and legacy.', 175, 'English', 'A towering crime saga whose quiet moments hit as hard as its violence—an enduring portrait of power and family.', 9.2, 'images/movie_bg/godfather.jpg', NULL, NULL, 'images/movie_bg/godfather.jpg'),
  ('Inception', 'SCI-FI / THRILLER', 2010, 'Christopher Nolan', 'A thief who steals corporate secrets through the use of dream-sharing technology is given the inverse task of planting an idea into the mind of a CEO, but his tragic past may doom the project and his team to disaster.', 148, 'English', 'A mind-bending heist film that fuses blockbuster spectacle with razor-sharp structure—Nolan turns dreams into a precision-engineered labyrinth.', 9.6, 'images/movie_bg/home/inception.jpg', 'images/movie_bg/home/inception.jpg', NULL, 'images/movie_bg/home/inception.jpg'),
  ('Conjuring 3', 'Horror / Thriller', 2021, 'Michael Chaves', 'A chilling case file that drags investigators into a battle over possession, faith, and the limits of proof—where the real terror is what can\'t be explained.', 112, 'English', 'A lean, dread-soaked entry that swaps jump-scares for a darker procedural momentum—supernatural horror framed like a crime story.', 8.3, 'images/movie_bg/conjuring3.jpg', NULL, NULL, 'images/movie_bg/conjuring3.jpg'),
  ('Fight Club', 'Drama / Thriller', 1999, 'David Fincher', 'A disillusioned office worker spirals into a clandestine underground movement that turns self-destruction into identity—and rebellion into a trap.', 139, 'English', 'A razor-edged satire with bruising style—equal parts cultural mirror and psychological grenade.', 9.1, 'images/movie_bg/fightclub.jpg', NULL, NULL, 'images/movie_bg/fightclub.jpg'),
  ('Marty Supreme', 'Drama / Sports', 2025, 'TBD', 'A hungry underdog with too much talent and too little patience fights his way through a brutal circuit where every win costs something—and every loss costs more.', 124, 'English', 'A swaggering rise-and-fall character study that treats competition as a pressure cooker—style-forward, but grounded in consequence.', 8.6, 'images/movie_bg/martysupreme.jpg', NULL, NULL, 'images/movie_bg/martysupreme.jpg');

INSERT INTO reviews (user_id, movie_id, rating, comment)
VALUES
  (1, 1, 5, 'A cosmic epic that balances intimate emotion with jaw-dropping scale.'),
  (1, 1, 4, 'Hans Zimmer\'s score and the docking sequence are pure cinema.'),
  (1, 2, 5, 'A tense, lonely survival puzzle that turns science into suspense.'),
  (1, 3, 5, 'A masterclass in power, family, and consequence—still unmatched.'),
  (1, 4, 5, 'A precision-engineered dream heist that rewards every rewatch.');
