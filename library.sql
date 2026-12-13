SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
--
-- 資料庫: `library`
--

-- --------------------------------------------------------

--
-- 資料表格式： `Publisher`
--
CREATE TABLE IF NOT EXISTS Publisher (
    publisher_id INT PRIMARY KEY,
    publisher_name VARCHAR(100) collate utf8_unicode_ci NOT NULL,
    tel VARCHAR(20) collate utf8_unicode_ci NOT NULL,
    mail VARCHAR(100) collate utf8_unicode_ci NOT NULL,
    addr VARCHAR(100) collate utf8_unicode_ci NOT NULL
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
-- --------------------------------------------------------

--
-- 資料表格式： `Author`
--
CREATE TABLE IF NOT EXISTS Author (
    author_id INT PRIMARY KEY,
    author_name VARCHAR(100) collate utf8_unicode_ci NOT NULL,
    sex enum('F','M','O') collate utf8_unicode_ci NOT NULL default 'F',
    birthdate DATE NOT NULL,
    mail VARCHAR(100) collate utf8_unicode_ci NOT NULL,
    publisher_id INT ,
    FOREIGN KEY (publisher_id) REFERENCES Publisher(publisher_id)
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
-- --------------------------------------------------------

--
-- 資料表格式： `Book`
--
CREATE TABLE IF NOT EXISTS Book (
    book_id INT PRIMARY KEY,
    title VARCHAR(200) collate utf8_unicode_ci NOT NULL,
    publish_date DATE NOT NULL,
    publisher_id INT,
    FOREIGN KEY (publisher_id) REFERENCES Publisher(publisher_id)
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
-- --------------------------------------------------------

--
-- 資料表格式： `Writes`
--
CREATE TABLE IF NOT EXISTS Writes (
    author_id INT,
    book_id INT,
    PRIMARY KEY (author_id, book_id),
    FOREIGN KEY (author_id) REFERENCES Author(author_id),
    FOREIGN KEY (book_id) REFERENCES Book(book_id)
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
-- --------------------------------------------------------

--
-- 資料表格式： `Category`
--
CREATE TABLE IF NOT EXISTS Category (
    category_id INT PRIMARY KEY,
    category_name VARCHAR(100) collate utf8_unicode_ci NOT NULL
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
-- --------------------------------------------------------

--
-- 資料表格式： `Classify`
--
CREATE TABLE IF NOT EXISTS Classify (
    category_id INT,
    book_id INT,
    PRIMARY KEY (category_id, book_id),
    FOREIGN KEY (category_id) REFERENCES Category(category_id),
    FOREIGN KEY (book_id) REFERENCES Book(book_id)
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
-- --------------------------------------------------------

--
-- 資料表格式： `Admin`（管理員帳號，密碼以 password_hash 儲存）
--
CREATE TABLE IF NOT EXISTS Admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) collate utf8_unicode_ci NOT NULL UNIQUE,
    password VARCHAR(255) collate utf8_unicode_ci NOT NULL
)ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- 預設管理員帳號：admin / 123456（上線前請務必修改）
INSERT INTO Admin (username, password) VALUES
('admin', '$2y$10$OG4QhtF2If.wOzyADXC4jutb5O2FqplVZ3ztaClXZ.2fMu66YY7De');



INSERT INTO Publisher (publisher_id, publisher_name, tel, mail, addr) VALUES
(1, '遠流出版', '02-12345678', 'contact@yuanliu.com', '台北'),
(2, '商周出版', '02-23456789', 'info@bizweekly.com', '新竹'),
(3, '皇冠文化', '02-34567890', 'service@crown.com', '台南');

INSERT INTO Author (author_id, author_name, sex, birthdate, mail, publisher_id) VALUES
(1, '陳志明', 'M', '1970-05-15', 'cmchen@mail.com', 1),
(2, '林美麗', 'F', '1980-03-22', 'mlin@mail.com', 2),
(3, '張大衛', 'M', '1965-11-30', 'davidchang@mail.com', 1),
(4, '李小慧', 'F', '1990-07-19', 'huili@mail.com', 3),
(5, '王子豪', 'M', '1985-09-08', 'zihao.wang@mail.com', 2);

INSERT INTO Book (book_id, title, publish_date, publisher_id) VALUES
(1, '資料庫系統概論', '2020-01-15', 1),
(2, '網頁設計入門', '2021-03-10', 2),
(3, 'AI人工智慧導論', '2022-05-12', 3),
(4, '深度學習實戰', '2021-07-01', 1),
(5, '行銷學原理', '2019-09-30', 2),
(6, '雲端運算基礎', '2023-02-25', 3),
(7, 'PHP與MySQL實作', '2020-11-20', 1),
(8, 'Python資料分析', '2022-08-08', 2),
(9, '企業管理概論', '2018-12-01', 3),
(10, '資安入門實戰', '2024-01-05', 1);

INSERT INTO Writes (author_id, book_id) VALUES
(1, 1),
(2, 2),
(3, 3),
(1, 4),
(2, 5),
(4, 6),
(1, 7),
(5, 8),
(3, 9),
(2, 10);

INSERT INTO Category (category_id, category_name) VALUES
(1, '資訊科技'),
(2, '行銷管理'),
(3, '企業管理');

INSERT INTO Classify (category_id, book_id) VALUES
(1, 1),
(1, 6),
(1, 8),
(2, 2),
(2, 5),
(2, 9),-- 企業管理概論 涉及行銷管理策略
(2, 10),-- 資安入門實戰 對行銷數據保護有影響
(3, 4),
(3, 7),
(2, 1),  -- 資料庫系統概論 也屬於 行銷管理（例如應用面）
(3, 3),  -- AI人工智慧導論 也和企業管理有關
(2, 4),  -- 深度學習實戰 也能應用於行銷分析
(3, 5),  -- 行銷學原理 也涵蓋企業策略
(3, 6),  -- 雲端運算基礎 和企業轉型有關
(2, 7),  -- PHP與MySQL實作 也可以做網站行銷工具
(3, 8);  -- Python資料分析 和企業決策密切相關
