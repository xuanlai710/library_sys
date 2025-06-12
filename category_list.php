<?php
session_start();
include("connmysql.php");

// 取得分類資料
$sql = "SELECT * FROM Category ORDER BY category_id ASC";
$result = $db_link->query($sql);
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>分類列表</title>
</head>
<body>
    <h1 align="center">分類列表</h1>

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
    <p></p>
    <table border="1" align="center">
        <tr>
            <th>編號</th>
            <th>分類名稱</th>
            <th>查看書籍</th>
            
        </tr>
        <?php
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['category_id'] . "</td>";
            echo "<td>" . $row['category_name'] . "</td>";
            echo "<td><a href='book/book_category.php?category_id=" . $row['category_id'] . "'>查看書籍</a></td>";
        //     if (isset($_SESSION['admin_id'])) {
        //         //<a href='add/delete_category.php?category_id=" . $row['category_id'] . "' onclick=\"return confirm('確定要刪除這本書嗎？')\">刪除</a>
        //         // echo "<td>
        //         //         <a href='add/add_category.php?category_id=" . $row['category_id'] . "'>修改</a> | 
                        
        //         //     </td>";
        //         // }
        //     echo "</tr>";
         }
        ?>
    </table>
</body>
</html>