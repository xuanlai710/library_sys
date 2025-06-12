<?php
session_start();
include("connmysql.php");

// 排序參數處理
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'publisher_id';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

$allowed_sort = ['publisher_id', 'publisher_name'];
$allowed_order = ['ASC', 'DESC'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'publisher_id';
if (!in_array($order, $allowed_order)) $order = 'ASC';

// 搜尋參數
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = '';
if ($search !== '') {
    $safe_search = $db_link->real_escape_string($search);
    $search_sql = "WHERE publisher_name LIKE '%$safe_search%'";
}

// 分頁設定
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start_from = ($page - 1) * $records_per_page;

// 查詢語句
$sql = "SELECT * 
    FROM Publisher $search_sql 
    ORDER BY $sort_by $order 
    LIMIT $start_from, $records_per_page";
$result = $db_link->query($sql);

// 計算總筆數
$count_result = $db_link->query("SELECT COUNT(*) AS total FROM Publisher $search_sql");
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);
?>
<html>
<head>
    <meta charset="UTF-8">
    <title>出版社列表</title>
</head>
<body>
<h1 align="center">出版社列表</h1>

<!-- 搜尋表單 -->
<form method="get" align="center">
    <input type="text" name="search" placeholder="搜尋出版社名稱" value="<?php echo htmlspecialchars($search); ?>">
    <!-- 保留排序狀態 -->
    <input type="hidden" name="sort_by" value="<?php echo $sort_by; ?>">
    <input type="hidden" name="order" value="<?php echo $order; ?>">
    <input type="submit" value="搜尋">
</form>

<!-- 導覽列 -->
<div align="center">
    <a href="index.php">書籍清單</a> | 
    <a href="author_list.php">作者列表</a> | 
    <a href="publisher_list.php">出版社列表</a> |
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

<!-- 排序表單 -->
<form method="get" align="center">
    排序依據：
    <select name="sort_by">
        <option value="publisher_id" <?php if ($sort_by == 'publisher_id') echo 'selected'; ?>>編號</option>
        <option value="publisher_name" <?php if ($sort_by == 'publisher_name') echo 'selected'; ?>>名稱</option>
    </select>
    排序方式：
    <select name="order">
        <option value="ASC" <?php if ($order == 'ASC') echo 'selected'; ?>>升冪(A~Z)</option>
        <option value="DESC" <?php if ($order == 'DESC') echo 'selected'; ?>>降冪(Z~A)</option>
    </select>
    <!-- 保留搜尋條件 -->
    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
    <input type="submit" value="排序">
</form>

<!-- 資料表 -->
<table border="1" align="center">
    <tr>
        <th>出版社編號</th>
        <th>名稱</th>
        <th>電話</th>
        <th>Email</th>
        <th>地址</th>
        <th>查看出版書籍</th>
        <?php if (isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
    </tr>
    <?php
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['publisher_id'] . "</td>";
        echo "<td>" . $row['publisher_name'] . "</td>";
        echo "<td>" . $row['tel'] . "</td>";
        echo "<td>" . $row['mail'] . "</td>";
        echo "<td>" . $row['addr'] . "</td>";
        echo "<td><a href='book/book_publisher.php?publisher_id=" . $row['publisher_id'] . "'>查看作品</a></td>";
        if (isset($_SESSION['admin_id'])) {
            //<a href='add/delete_publisher.php?publisher_id=$" . $row['publisher_id'] . "' onclick=\"return confirm('確定要刪除該出版社嗎？')\">刪除</a>
            echo "<td>
                <a href='add/add_publisher.php?publisher_id=" . $row['publisher_id'] . "'>修改</a> | 
                <a href='add/delete_publisher.php?publisher_id=" . $row['publisher_id'] . "' onclick=\"return confirm('確定要刪除該出版社嗎？')\">刪除</a>
                </td>";
            }
        echo "</tr>";
    }
    ?>
</table>

<!-- 分頁按鈕 -->
<div align="center">
    <p>
        <?php
        if ($page > 1) {
            echo "<a href='?sort_by=$sort_by&order=$order&search=$search&page=" . ($page - 1) . "'>← 上一頁</a> ";
        } else {
            echo "<span style='visibility:hidden;'>← 上一頁</span> ";
        }

        echo "第 $page 頁 / 共 $total_pages 頁";

        if ($page < $total_pages) {
            echo " <a href='?sort_by=$sort_by&order=$order&search=$search&page=" . ($page + 1) . "'>下一頁 →</a>";
        } else {
            echo " <span style='visibility:hidden;'>下一頁 →</span>";
        }
        ?>
    </p>
</div>
</body>
</html>
