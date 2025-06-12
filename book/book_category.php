<?php
include("../connmysql.php");

// 檢查是否有傳入 category_id
if (!isset($_GET['category_id'])) {
    echo "未指定分類";
    exit;
}

$category_id = intval($_GET['category_id']);

// 取得分類名稱
$category_sql = "SELECT category_name FROM Category WHERE category_id = $category_id";
$category_result = $db_link->query($category_sql);
$category_name = ($category_result && $category_result->num_rows > 0) ? $category_result->fetch_assoc()['category_name'] : "未知分類";

// 查詢該分類下的所有書籍
$sql = "
    SELECT 
        b.book_id, 
        b.title, 
        b.publish_date, 
        p.publisher_name, 
        p.publisher_id
    FROM Book b
    JOIN Classify c ON b.book_id = c.book_id
    JOIN Publisher p ON b.publisher_id = p.publisher_id
    WHERE c.category_id = $category_id
    ORDER BY b.book_id ASC";

$result = $db_link->query($sql);
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>分類：<?php echo $category_name; ?> 的書籍</title>
</head>
<body>
    <h1 align="center">分類「<?php echo $category_name; ?>」的書籍</h1>
    <p align="center"><a href="javascript:history.back()">← 返回上一頁</a></p>
    <!-- 導覽列 
    <div align="center">
        <a href="../index.php">書籍清單</a> | 
        <a href="../author_list.php">作者列表</a> | 
        <a href="../publisher_list.php">出版社列表</a> | 
        <a href="../category_list.php">分類列表</a>
    </div>-->

    <table border="1" align="center">
        <tr>
            <th>編號</th>
            <th>書名</th>
            <th>作者</th>
            <th>出版日期</th>
            <th>出版社</th>
        </tr>
        <?php
        while ($row = $result->fetch_assoc()) {
            $book_id = $row['book_id'];
            $title = $row['title'];
            $publish_date = $row['publish_date'];
            $publisher_name = $row['publisher_name'];
            $publisher_id = $row['publisher_id'];

            // 查詢作者
            $author_sql = "SELECT a.author_name, a.author_id 
                           FROM Writes w 
                           JOIN Author a ON w.author_id = a.author_id 
                           WHERE w.book_id = $book_id";
            $author_result = $db_link->query($author_sql);
            $author_links = [];
            while ($a = $author_result->fetch_assoc()) {
                $author_links[] = "<a href='book_author.php?author_id={$a['author_id']}'>{$a['author_name']}</a>";
            }

            echo "<tr>";
            echo "<td>$book_id</td>";//書id
            echo "<td>$title</td>";//書名
            echo "<td>" . implode(", ", $author_links) . "</td>";//作者
            echo "<td>$publish_date</td>";//出版日期
            echo "<td><a href='book_publisher.php?publisher_id=$publisher_id'>$publisher_name</a></td>";//出版社
            echo "</tr>";
        }
        ?>
    </table>
</body>
</html>
