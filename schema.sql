-- ============================================================
-- URL Shortener Database Schema
-- Author : Anesh Raj S/O Agilan
-- ============================================================

CREATE DATABASE IF NOT EXISTS url_shortener;
USE url_shortener;

CREATE TABLE IF NOT EXISTS urls (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    original_url TEXT         NOT NULL,
    short_code   VARCHAR(20)  NOT NULL UNIQUE,
    click_count  INT          DEFAULT 0,
    created_at   DATETIME     NOT NULL
);

CREATE TABLE IF NOT EXISTS clicks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    url_id      INT          NOT NULL,
    ip_address  VARCHAR(45),
    user_agent  TEXT,
    clicked_at  DATETIME     NOT NULL,
    FOREIGN KEY (url_id) REFERENCES urls(id) ON DELETE CASCADE
);

-- Sample data
INSERT INTO urls (original_url, short_code, click_count, created_at) VALUES
('https://www.linkedin.com/in/anesh-raj', 'anesh', 12, NOW()),
('https://github.com/anesh-a11',          'github', 7,  NOW()),
('https://anesh-a11.github.io',           'port',   19, NOW());
