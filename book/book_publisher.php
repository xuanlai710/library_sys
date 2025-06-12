<?php
include("../connmysql.php");

$publisher_id = intval($_GET['publisher_id']);

// 查詢出版社名稱
$pub_sql = "SELECT publisher_name FROM Publisher WHERE publisher_id = $publisher_id";
$pub_result = $db_link->query($pub_sql);
$publisher_name = $pub_result->fetch_assoc()['publisher_name'];

$sql = "
    SELECT b.book_id, b.title, b.publish_date
    FROM Book b
    WHERE b.publisher_id = $publisher_id
    ORDER BY b.book_id ASC
";
$result = $db_link->query($sql);
?>
<html>
<head><meta charset="UTF-8"><title>出版社書籍清單</title></head>
<body>
    <h1 align="center"><?php echo $publisher_name; ?> 的出版書籍</h1>
    <table border="1" align="center">
    <tr>
        <th>編號</th>
        <th>書名</th>
        <th>出版日期</th>
    </tr>
    <p align="center"><a href="javascript:history.back()">← 返回上一頁</a></p>
    <?php
    while($row = $result->fetch_assoc()){
        echo "<tr>";
        echo "<td>{$row['book_id']}</td>";
        echo "<td>{$row['title']}</td>";
        echo "<td>{$row['publish_date']}</td>";
        echo "</tr>";
    }
    ?>
    </table>
    
</body>
</html>
