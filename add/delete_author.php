<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");
csrf_verify();

if (isset($_POST['author_id'])) {
    $author_id = intval($_POST['author_id']);
    // 檢查是否仍有書籍與該作者關聯
    $check = $db_link->query("SELECT * FROM Writes WHERE author_id = $author_id");
    if ($check->num_rows > 0) {
        echo "無法刪除：此作者仍有書籍關聯。<br>";
        echo "<a href='../author_list.php'>← 返回作者列表</a>";
        exit();
    }

    // 執行刪除
    $stmt = $db_link->prepare("DELETE FROM Author WHERE author_id = ?");
    $stmt->bind_param("i", $author_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ../author_list.php");
    exit();
} else {
    echo "錯誤：未指定作者。";
}
?>
