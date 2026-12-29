-- Cloudflare D1 (SQLite) Schema & Seed Data for Farm Weather Updates (AgriBoost)
-- Converted from agric/agric/agric.sql

CREATE TABLE IF NOT EXISTS agri_tips (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  description TEXT NOT NULL,
  region TEXT NOT NULL,
  type TEXT NOT NULL,
  date_t TEXT NOT NULL
);

INSERT OR IGNORE INTO agri_tips (id, description, region, type, date_t) VALUES
(2, 'insecticide Thiamethoxam 30% SC, 21% SC, good control effect on rice planthopper Usage method 1. To control rice planthopper, 25% thiamethoxazine ', 'Harare', 'Agricultural Insecticides', '2020-01-12');

CREATE TABLE IF NOT EXISTS farmers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  surname TEXT NOT NULL,
  phone TEXT NOT NULL,
  region TEXT NOT NULL,
  joined_date TEXT NOT NULL
);

INSERT OR IGNORE INTO farmers (id, name, surname, phone, region, joined_date) VALUES
(3, 'tapiwa', 'mhishi', '0775011617', 'Harare', '2020-01-12'),
(5, 'Gideon', 'Machuve', '0775509424', 'Harare', '2020-01-12');

CREATE TABLE IF NOT EXISTS forecasting (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tempa TEXT NOT NULL,
  region TEXT NOT NULL,
  daily TEXT NOT NULL,
  date_t TEXT NOT NULL
);

INSERT OR IGNORE INTO forecasting (id, tempa, region, daily, date_t) VALUES
(1, '24', 'Harare', 'partly Clouds', '12 Jan 2020');

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  surname TEXT NOT NULL,
  username TEXT NOT NULL,
  password TEXT NOT NULL,
  type TEXT NOT NULL
);

INSERT OR IGNORE INTO users (id, name, surname, username, password, type) VALUES
(1, 'john', 'admin', 'admin', '827ccb0eea8a706c4c34a16891f84e7b', 'user'),
(4, 'sam', 'strover', 'samstrover', '827ccb0eea8a706c4c34a16891f84e7b', 'user'),
(5, 'chido', 'makura', '', 'd41d8cd98f00b204e9800998ecf8427e', 'user');
