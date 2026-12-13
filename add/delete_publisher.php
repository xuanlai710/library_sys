<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");
csrf_verify();


if (isset($_POST['publisher_id'])) {
    $publisher_id = intval($_POST['publisher_id']);

    // 先檢查是否有書籍使用此出版社
    $check = $db_link->query("SELECT COUNT(*) AS count FROM Book WHERE publisher_id = $publisher_id");
    $row = $check->fetch_assoc();
    $count = $row['count']; // 或 $row[0] 若用 fetch_row()

    if ( $count > 0) {
        echo "無法刪除：此出版社仍有書籍關聯。<br>";
        echo "<a href='../publisher_list.php'>← 返回出版社列表</a>";
        exit();
    }
    
    // $stmt->bind_param("i", $publisher_id);
    // $stmt->execute();
    // $stmt->bind_result($count);
    // $stmt->fetch();
    // $stmt->close();

    // if ($count > 0) {
    //     // 有書籍，不能刪除
    //     $error = "此出版社尚有書籍，無法刪除！";
    // } 
    //else {
        // 無書籍，可以刪除
    $stmt = $db_link->prepare("DELETE FROM Publisher WHERE publisher_id = ?");
    // if (!$stmt) {
    //     die("Prepare failed: (" . $db_link->errno . ") " . $db_link->error);
    // }
    $stmt->bind_param("i", $publisher_id);
    $stmt->execute();
    $stmt->close();

    header("Location: ../publisher_list.php");
    exit();
    //}
}else {
    echo "錯誤：未指定作者。";
}

?>

