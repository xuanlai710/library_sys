<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");
csrf_verify();

if (isset($_POST['category_id'])) {
    $category_id = intval($_POST['category_id']);

    // 檢查是否仍有書籍屬於該分類
    $stmt = $db_link->prepare("SELECT COUNT(*) FROM Classify WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();

    if ($count > 0) {
        echo "無法刪除：此分類仍有書籍關聯。<br>";
        echo "<a href='../category_list.php'>← 返回分類列表</a>";
        exit();
    }

    // 執行刪除
    $stmt = $db_link->prepare("DELETE FROM Category WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ../category_list.php");
    exit();
} else {
    echo "錯誤：未指定分類。";
}
?>
