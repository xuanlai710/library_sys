# 圖書管理系統 Library Management System

以 **PHP + MySQL** 開發的圖書管理網站。一般使用者可以瀏覽、搜尋書籍、作者、出版社與分類；管理員登入後可以新增、修改、刪除資料。

專案重點放在**關聯式資料庫設計**（多對多關聯）、**共用版面模組化**，以及常見的 **Web 安全防護**（SQL Injection、XSS、CSRF、Session Fixation 等）。

---

## 畫面截圖

### 書籍清單（訪客）
可依書名搜尋、依編號／書名／出版日期排序，並分頁瀏覽。作者、出版社、分類都可以點擊，查看相關書籍。

![書籍清單](docs/screenshots/01_book_list.png)

### 書籍清單（管理員登入後）
導覽列出現新增功能與「修改密碼」，每一列多了「修改」、「刪除」按鈕。

![管理員書籍清單](docs/screenshots/02_book_list_admin.png)

| 作者列表 | 某作者的著作 |
|:---:|:---:|
| ![作者列表](docs/screenshots/03_author_list.png) | ![作者著作](docs/screenshots/04_book_by_author.png) |

| 修改書籍（多對多：作者、分類可多選） | 伺服器端驗證錯誤提示 |
|:---:|:---:|
| ![修改書籍](docs/screenshots/05_edit_book.png) | ![驗證錯誤](docs/screenshots/06_validation.png) |

| 管理員登入 | 修改密碼 |
|:---:|:---:|
| ![登入](docs/screenshots/07_login.png) | ![修改密碼](docs/screenshots/08_change_password.png) |

---

## 功能

**訪客**
- 書籍、作者、出版社、分類四種列表
- 關鍵字搜尋、排序、分頁、跳頁
- 點擊作者／出版社／分類，查看相關書籍

**管理員**
- 登入／登出、修改密碼
- 書籍、作者、出版社、分類的新增、修改、刪除
- 新增書籍時可同時選擇多位作者、多個分類
- 新增作者時即時檢查編號是否重複（AJAX）
- 刪除前檢查關聯：仍有書籍的作者、出版社、分類不可刪除

---

## 使用技術

| 類別 | 技術 |
|---|---|
| 後端 | PHP 7（mysqli、prepared statements） |
| 資料庫 | MySQL / MariaDB（InnoDB、外鍵、交易） |
| 前端 | HTML、Bootstrap 5.3、jQuery 3.7 |
| 開發環境 | XAMPP（Apache + PHP + MariaDB）、phpMyAdmin |
| 版本控制 | Git、GitHub |

---

## 資料庫設計

書籍與作者、書籍與分類都是**多對多**關係，分別用 `Writes`、`Classify` 關聯表連接。

![資料庫 ER 圖](docs/er_diagram.png)

- **一對多**：一家出版社出版多本書、簽約多位作者（`Book.publisher_id`、`Author.publisher_id` 為外鍵）
- **多對多**：`Writes`、`Classify` 以兩個外鍵組成複合主鍵，避免重複配對
- **Admin**：獨立的帳號表，`username` 唯一，`password` 存 `password_hash()` 雜湊值

---

## 安全防護

| 威脅 | 防護方式 | 位置 |
|---|---|---|
| SQL Injection | Prepared statements；排序欄位使用白名單 | 各頁面 |
| XSS | 輸出一律 `htmlspecialchars()` | 各頁面 |
| CSRF | 每個 session 產生隨機 token，修改資料的表單都要驗證；刪除改為 POST | `csrf.php` |
| 密碼外洩 | `password_hash()` / `password_verify()`，資料庫不存明文 | `admin_login.php`、`change_password.php` |
| Session Fixation | 登入、改密碼後 `session_regenerate_id(true)` | `admin_login.php` |
| 資料不一致 | 書籍與作者、分類關聯以**交易**寫入，失敗整筆還原 | `add/add_book.php` |
| 不合法輸入 | 伺服器端驗證（日期、Email、必填、外鍵存在） | `add/*.php` |

---

## 專案結構

```
library/
├── index.php              # 書籍清單（首頁）
├── author_list.php        # 作者列表
├── publisher_list.php     # 出版社列表
├── category_list.php      # 分類列表
├── admin_login.php        # 管理員登入
├── admin_logout.php       # 登出
├── change_password.php    # 修改密碼
├── connmysql.php          # 資料庫連線
├── csrf.php               # CSRF 防護函式
├── config.example.php     # 資料庫設定範本（複製為 config.php）
├── library.sql            # 建立資料表與範例資料
├── includes/              # 共用版面模組
│   ├── header.php         #   HTML head + 導覽列
│   ├── footer.php         #   頁尾
│   └── pagination.php     #   分頁元件 render_pagination()
├── add/                   # 新增／修改／刪除（需登入）
│   ├── add_book.php       add_author.php    add_publisher.php    add_category.php
│   └── delete_book.php    delete_author.php delete_publisher.php delete_category.php
├── book/                  # 依作者／出版社／分類查看書籍
│   └── book_author.php    book_publisher.php    book_category.php
└── docs/                  # README 用的 ER 圖與截圖
```

---

## 安裝與執行

1. 安裝 [XAMPP](https://www.apachefriends.org/)，將專案放到 `C:\xampp\htdocs\library`。
2. 開啟 XAMPP Control Panel，啟動 **Apache** 與 **MySQL**。
3. 開啟 `http://localhost/phpmyadmin`，建立資料庫 `library`（編碼 `utf8_unicode_ci`），匯入 `library.sql`。
4. 複製 `config.example.php` 並改名為 `config.php`，填入資料庫帳號密碼。
5. 瀏覽 `http://localhost/library/`。

預設管理員帳號：`admin` / `123456`（請登入後立即於「修改密碼」更改）。
