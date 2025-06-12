<!--使用者登入後會顯示所有書籍，資料庫中書名、書籍作者、出版日、出版社、標籤是Author、Publisher、Category中的id，因此顯示時要先連結這三個table，
再根據id查出name作顯示

Book (book_id, title, publish_date, publisher_id)

Author (author_id, author_name, sex, birthdate, mail, publisher_id)

Publisher (publisher_id, publisher_name, tel, mail, addr)

Writes (author_id, book_id)  M:N 關聯表

Category (category_id, category_name) 

Classify (book_id, category_id)  書籍與分類的 M:N 關聯表-->
<?php
    session_start();
    include("connmysql.php");

    // 取得排序依據與方式（預設用 book_id 升冪）
    $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'book_id';
    $order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

    // 安全篩選避免 SQL Injection
    $allowed_sort = ['book_id', 'title', 'publish_date'];
    $allowed_order = ['ASC', 'DESC'];
    if (!in_array($sort_by, $allowed_sort)) $sort_by = 'book_id';
    if (!in_array($order, $allowed_order)) $order = 'ASC';

    //查詢所用
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    $search_condition = '';
    if ($keyword !== '') {
        $safe_keyword = $db_link->real_escape_string($keyword);
        $search_condition = "WHERE b.title LIKE '%$safe_keyword%'";
    }

    // 分頁設定
    $records_per_page = 10; // 每頁顯示筆數
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    $start_from = ($page - 1) * $records_per_page;

    $sql_query = 
    "SELECT 
        b.book_id,
        b.title,
        b.publish_date,
        p.publisher_name,
        b.publisher_id
    FROM Book b
    JOIN Publisher p ON b.publisher_id = p.publisher_id
    $search_condition
    ORDER BY $sort_by $order
    LIMIT $start_from, $records_per_page";

    $result = $db_link->query($sql_query);
    $total_query = "SELECT COUNT(*) AS total FROM Book b $search_condition";
    $total_result = $db_link->query($total_query);
    $total_row = $total_result->fetch_assoc();
    $total_records = $total_row['total'];
    $total_pages = ceil($total_records / $records_per_page);

?>

<html>
    <head>
        <meta charset="UTF-8">
        <title>圖書管理系統</title>
    </head>
    <body>
        <h1 align="center">書籍清單</h1>
        <!--搜尋-->
        <form method="get" align="center">
            書名搜尋：<input type="text" name="keyword" value="<?php echo isset($_GET['keyword']) ? htmlspecialchars($_GET['keyword']) : ''; ?>">
            <!-- 保留排序狀態 -->
            <input type="hidden" name="sort_by" value="<?php echo $sort_by; ?>">
            <input type="hidden" name="order" value="<?php echo $order; ?>">
            <input type="submit" value="搜尋">
        </form>
         <!--  導覽列 -->
        <div align="center">
            <a href="index.php">書籍清單</a> | 
            <a href="author_list.php">作者列表</a> | 
            <a href="publisher_list.php">出版社列表</a>|
            <a href="category_list.php">分類列表</a>

            <?php 
                //session_start(); 
                if (isset($_SESSION['admin_id'])): ?>
                    <br><br>
                    <strong>管理功能：</strong>
                    <a href="add/add_book.php">新增書籍</a> | 
                    <a href="add/add_author.php">新增作者</a> | 
                    <a href="add/add_publisher.php">新增出版社</a> | 
                    <a href="add/add_category.php">新增分類</a> |
                    <a href="admin_logout.php" style="color:red;">登出</a>
                <?php else: ?>
                    <br><br>
                    <a href="admin_login.php">管理員登入</a>
                <?php endif; 
            ?>
        </div>
        <p align="center">目前資料筆數：<?php echo $total_records; ?></p>

        <!-- 排序選單 -->
        <form method="get" align="center">
            排序依據：
            <select name="sort_by">
                <option value="book_id" <?php if ($sort_by == 'book_id') echo 'selected'; ?>>編號</option>
                <option value="title" <?php if ($sort_by == 'title') echo 'selected'; ?>>書名</option>
                <option value="publish_date" <?php if ($sort_by == 'publish_date') echo 'selected'; ?>>出版日期</option>
            </select>
            排序方式：
            <select name="order">
                <option value="ASC" <?php if ($order == 'ASC') echo 'selected'; ?>>升冪(A~Z)</option>
                <option value="DESC" <?php if ($order == 'DESC') echo 'selected'; ?>>降冪(Z~A)</option>
            </select>
            <!-- 保留搜尋條件 -->
            <input type="hidden" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>">
            <input type="submit" value="排序">
        </form>
        
        <!-- 資料表格 -->
        <table border="1" align="center">
            <tr>
                <th>編號</th>
                <th>書名</th>
                <th>作者</th>
                <th>出版日期</th>
                <th>出版社</th>
                <th>分類</th>
                <?php if (isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
            </tr>
            <?php
                while ($row = $result->fetch_assoc()) {
                    $book_id = $row["book_id"];
                    $title = $row["title"];
                    $publish_date = $row["publish_date"];
                    $publisher_name = $row["publisher_name"];
                    $publisher_id = $row["publisher_id"];

                    // 查詢作者
                    $author_sql = "SELECT a.author_id, a.author_name FROM Writes w 
                                    JOIN Author a ON w.author_id = a.author_id 
                                    WHERE w.book_id = $book_id";
                    $author_result = $db_link->query($author_sql);
                    $author_links = [];
                    while ($author_row = $author_result->fetch_assoc()) {
                        $aid = $author_row["author_id"];
                        $aname = $author_row["author_name"];
                        $author_links[] = "<a href='book/book_author.php?author_id=$aid'>$aname</a>";
                    }
                    $author_list = implode("<br>", $author_links);

                    // 查詢分類（一次拿 category_id 與 category_name）
                    $category_sql = "
                        SELECT c.category_id, c.category_name 
                        FROM Classify cl 
                        JOIN Category c ON cl.category_id = c.category_id 
                        WHERE cl.book_id = $book_id";
                    $category_result = $db_link->query($category_sql);

                    $category_links = [];
                    while ($category_row = $category_result->fetch_assoc()) {
                        $cid = $category_row["category_id"];
                        $cname = $category_row["category_name"];
                        $category_links[] = "<a href='book/book_category.php?category_id=$cid'>$cname</a>";
                    }
                    $category_list = implode(", ", $category_links);


                    // 顯示一列
                    echo "<tr>";
                    echo "<td>$book_id</td>";
                    echo "<td>$title</td>";
                    echo "<td>$author_list</td>";
                    echo "<td>$publish_date</td>";
                    echo "<td><a href='book/book_publisher.php?publisher_id=$publisher_id'>$publisher_name</a></td>";
                    echo "<td>$category_list</td>";
                    if (isset($_SESSION['admin_id'])) {
                    echo "<td>
                            <a href='add/add_book.php?book_id=$book_id'>修改</a> | 
                            <a href='add/delete_book.php?book_id=$book_id' onclick=\"return confirm('確定要刪除這本書嗎？')\">刪除</a>
                        </td>";
                    }
                    echo "</tr>";
                }

            ?>
        </table>
        <!-- 分頁導覽 -->
        <div align="center">
            <P>
            <?php 
            if ($page > 1) {//不是第一頁時，顯示上頁按鈕
                echo "<a href='?page=".($page - 1)."&sort_by=$sort_by&order=$order&keyword=".urlencode($keyword)."'>← 上一頁</a>";
            } else {
                echo "<span style='visibility:hidden;'>← 上一頁</span>";
            }

            echo "第 $page 頁 / 共 $total_pages 頁";

            if ($page < $total_pages) {//不是最後頁時，顯示下頁按鈕
                echo "<a href='?page=".($page + 1)."&sort_by=$sort_by&order=$order&keyword=".urlencode($keyword)."'>下一頁 →</a>";
            } else {
                echo "<span style='visibility:hidden;'>下一頁 →</span>";
            }
            ?></P>
        </div>

    </body>
</html>
