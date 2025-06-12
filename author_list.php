<?php
session_start();
include("connmysql.php");

// 取得排序依據與方式（預設用 author_id 升冪）
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'author_id';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

$allowed_sort = ['author_id', 'author_name'];
$allowed_order = ['ASC', 'DESC'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'author_id';
if (!in_array($order, $allowed_order)) $order = 'ASC';

// 取得搜尋關鍵字
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = '';
if ($search !== '') {
    $escaped = $db_link->real_escape_string($search);
    $search_sql = " WHERE a.author_name LIKE '%$escaped%'";
}

// 建立 SQL 語句
$sql = 
"   SELECT a.*, p.publisher_name 
    FROM Author a
    LEFT JOIN Publisher p ON a.publisher_id = p.publisher_id
    $search_sql
    ORDER BY $sort_by $order
";

//$sql .= " ";
$result = $db_link->query($sql);
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>作者列表</title>
</head>
<body>
    <h1 align="center">作者列表</h1>

    <!-- 搜尋功能 -->
    <form method="get" align="center">
        <input type="text" name="search" placeholder="搜尋作者名稱" value="<?php echo htmlspecialchars($search); ?>">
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

    <!-- 排序選單 -->
    <form method="get" align="center">
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        排序依據：
        <select name="sort_by">
            <option value="author_id" <?php if ($sort_by == 'author_id') echo 'selected'; ?>>編號</option>
            <option value="author_name" <?php if ($sort_by == 'author_name') echo 'selected'; ?>>姓名</option>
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

    <table border="1" align="center">
        <tr>
            <th>作者編號</th>
            <th>姓名</th>
            <th>性別</th>
            <th>生日</th>
            <th>Email</th>
            <th>簽約出版社</th>
            <th>查看書籍</th>
            <?php if (isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
        </tr>
        <?php
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>"  . $row['author_id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['author_name']) . "</td>";
            echo "<td>" . $row['sex'] . "</td>";
            echo "<td>" . $row['birthdate'] . "</td>";
            echo "<td>" . $row['mail'] . "</td>";
            echo "<td>" . ($row['publisher_name'] ?? '—') . "</td>";
            echo "<td><a href='book/book_author.php?author_id=" . $row['author_id'] . "'>查看作品</a></td>";
            if (isset($_SESSION['admin_id'])) {
                    echo "<td>
                            <a href='add/add_author.php?author_id="  . $row['author_id'] . "'>修改</a> | 
                            <a href='add/delete_author.php?author_id="  . $row['author_id'] . "' onclick=\"return confirm('確定要刪除該作者嗎嗎？')\">刪除</a>
                        </td>";
                    }
            echo "</tr>";
        }
        ?>
    </table>
</body>
</html>
