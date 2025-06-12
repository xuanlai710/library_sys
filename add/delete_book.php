<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include("../connmysql.php");

if (isset($_GET['book_id'])) {
    $book_id = intval($_GET['book_id']);

    // 先刪除相關的資料
    $db_link->query("DELETE FROM Writes WHERE book_id = $book_id");
    $db_link->query("DELETE FROM Classify WHERE book_id = $book_id");

    // 再刪除主書籍資料
    $stmt = $db_link->prepare("DELETE FROM Book WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ../index.php");
    exit();
} else {
    echo "錯誤：未指定要刪除的書籍。";
}
?>
