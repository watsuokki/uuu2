-- База данных OLIMP_1 для OpenServer
-- Как создать: PhpMyAdmin -> Импорт -> выбрать этот файл

CREATE DATABASE IF NOT EXISTS OLIMP_1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE OLIMP_1;

-- Категории номеров
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  description VARCHAR(255)
);

-- Гостиничные номера
CREATE TABLE rooms (
  number INT PRIMARY KEY,
  category_id INT,
  description VARCHAR(255),
  floor INT,
  price DECIMAL(10,2),
  places INT,
  status VARCHAR(10) DEFAULT 'free',
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Клиенты
CREATE TABLE clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  surname VARCHAR(50) NOT NULL,
  name VARCHAR(50) NOT NULL,
  patronymic VARCHAR(50) NOT NULL,
  gender VARCHAR(2) NOT NULL,
  birth_date DATE NOT NULL,
  pass_series VARCHAR(10) NOT NULL,
  pass_number VARCHAR(10) NOT NULL,
  pass_date DATE NOT NULL,
  pass_by VARCHAR(255) NOT NULL,
  address VARCHAR(255) NOT NULL,
  bonus_card VARCHAR(20) DEFAULT 'отсутствует'
);

-- Договоры
CREATE TABLE contracts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contract_date DATE NOT NULL,
  client_id INT,
  room_number INT,
  date_in DATE NOT NULL,
  date_out DATE NOT NULL,
  summa DECIMAL(10,2),
  FOREIGN KEY (client_id) REFERENCES clients(id),
  FOREIGN KEY (room_number) REFERENCES rooms(number)
);

-- Первоначальное заполнение
INSERT INTO categories (name, description) VALUES
('Эконом', 'Бюджетный номер'),
('Стандарт', 'Уютный номер с видом на город'),
('Люкс', 'Просторный номер с видом на парк');

INSERT INTO rooms (number, category_id, description, floor, price, places, status) VALUES
(101, 1, '1-местный, 1 этаж', 1, 1500, 1, 'free'),
(102, 1, '2-местный, 1 этаж', 1, 2000, 2, 'free'),
(201, 2, '2-местный с балконом', 2, 3500, 2, 'free'),
(202, 2, '3-местный, 2 этаж', 2, 4500, 3, 'free'),
(301, 3, 'Люкс 2-местный', 3, 8000, 2, 'free'),
(302, 3, 'Люкс 4-местный', 3, 12000, 4, 'free');

INSERT INTO clients (surname, name, patronymic, gender, birth_date, pass_series, pass_number, pass_date, pass_by, address, bonus_card) VALUES
('Иванов', 'Иван', 'Иванович', 'М', '1990-05-10', '1234', '567890', '2010-06-01', 'УФМС Ростова', 'г. Ростов, ул. Ленина 1', 'обычная'),
('Петрова', 'Анна', 'Сергеевна', 'Ж', '1995-03-15', '4321', '123456', '2015-04-20', 'УФМС Ростова', 'г. Ростов, ул. Мира 5', 'золотая');
