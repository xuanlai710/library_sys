<?php
include("../connmysql.php");

$author_id = intval($_GET['author_id']);

// 查詢作者名稱
$author_name_sql = "SELECT author_name FROM Author WHERE author_id = $author_id";
$name_result = $db_link->query($author_name_sql);
$author_name = $name_result->fetch_assoc()['author_name'];

// // 排序參數處理
// $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'book_id';
// $order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
// $allowed_sort = ['book_id', 'title', 'publish_date'];
// $allowed_order = ['ASC', 'DESC'];
// if (!in_array($sort_by, $allowed_sort)) $sort_by = 'book_id';
// if (!in_array($order, $allowed_order)) $order = 'ASC';

// // 分頁參數
// $records_per_page = 10;
// $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
// $start_from = ($page - 1) * $records_per_page;

// // 查詢總筆數
// $count_sql = "
//     SELECT COUNT(*) AS total 
//     FROM Book b
//     JOIN Writes w ON b.book_id = w.book_id
//     WHERE w.author_id = $author_id
// ";
// $count_result = $db_link->query($count_sql);
// $total_records = $count_result->fetch_assoc()['total'];
// $total_pages = ceil($total_records / $records_per_page);

// 主查詢ORDER BY $sort_by $order LIMIT $start_from, $records_per_page
$sql = "
    SELECT b.book_id, b.title, b.publish_date, p.publisher_name, p.publisher_id
    FROM Book b
    JOIN Writes w ON b.book_id = w.book_id
    JOIN Publisher p ON b.publisher_id = p.publisher_id
    WHERE w.author_id = $author_id
";
$result = $db_link->query($sql);
?>
<html>
<head>
    <meta charset="UTF-8">
    <title>作者書籍清單</title>
</head>
<body>
    <h1 align="center"><?php echo htmlspecialchars($author_name); ?> 的著作</h1>
    <p align="center"><a href="javascript:history.back()">← 返回上一頁</a></p>

    <!-- 排序選單 -->
    <form method="get" align="center">
        <input type="hidden" name="author_id" value="<?php echo $author_id; ?>">
        <!-- 排序依據：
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
        <input type="submit" value="排序">-->
    </form> 

    <table border="1" align="center">
        <tr>
            <th>編號</th>
            <th>書名</th>
            <th>出版日期</th>
            <th>出版社</th>
        </tr>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['book_id']; ?></td>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo $row['publish_date']; ?></td>
            <td><a href='book_publisher.php?publisher_id=<?php echo $row['publisher_id']; ?>'><?php echo htmlspecialchars($row['publisher_name']); ?></a></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <!-- 分頁控制 -->
    <!-- <div align="center">
        <p>
            <?php if ($page > 1): ?>
                <a href="?author_id=<?php echo $author_id; ?>&sort_by=<?php echo $sort_by; ?>&order=<?php echo $order; ?>&page=<?php echo $page - 1; ?>">← 上一頁</a>
            <?php else: ?>
                <span style="visibility: hidden;">← 上一頁</span>
            <?php endif; ?>

            第 <?php echo $page; ?> 頁 / 共 <?php echo $total_pages; ?> 頁

            <?php if ($page < $total_pages): ?>
                <a href="?author_id=<?php echo $author_id; ?>&sort_by=<?php echo $sort_by; ?>&order=<?php echo $order; ?>&page=<?php echo $page + 1; ?>">下一頁 →</a>
            <?php else: ?>
                <span style="visibility: hidden;">下一頁 →</span>
            <?php endif; ?>
        </p>
    </div> -->
</body>
</html>
