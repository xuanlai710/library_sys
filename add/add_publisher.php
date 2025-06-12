<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");

$is_edit = false;
$publisher_id = '';
$publisher_name = '';
$address = '';
$phone = '';
$email = '';
$error = '';

// 進入修改模式，載入資料
if (isset($_GET['publisher_id'])) {
    $is_edit = true;
    $publisher_id = intval($_GET['publisher_id']);

    $stmt = $db_link->prepare("SELECT publisher_name, addr, tel, mail FROM Publisher WHERE publisher_id = ?");
    
    $stmt->bind_param("i", $publisher_id);
    $stmt->execute();
    $stmt->bind_result($publisher_name, $address, $phone, $email);
    $stmt->fetch();
    $stmt->close();
}

// 表單送出處理
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $publisher_id = isset($_POST['publisher_id']) ? intval($_POST['publisher_id']) : 0;
    $publisher_name = trim($_POST['publisher_name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    if ($publisher_id <= 0) {
        $error = "出版社編號為必填且須大於0";
    } elseif ($publisher_name === '') {
        $error = "出版社名稱為必填";
    } else {
        if ($is_edit) {
            // 修改
            //$stmt = $db_link->prepare("UPDATE Publisher SET publisher_name=?, address=?, phone=?, email=? WHERE publisher_id=?");
            $stmt = $db_link->prepare("UPDATE Publisher SET publisher_name=?, addr=?, tel=?, mail=? WHERE publisher_id=?");
            $stmt->bind_param("ssssi", $publisher_name, $address, $phone, $email, $publisher_id);
            $stmt->execute();
            $stmt->close();

            header("Location: ../publisher_list.php");
            exit();
        } else {
            // 新增前檢查 id 是否已存在
            $stmt = $db_link->prepare("SELECT COUNT(*) FROM Publisher WHERE publisher_id = ?");
            $stmt->bind_param("i", $publisher_id);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();

            if ($count > 0) {
                $error = "出版社編號已存在，請輸入不同的編號";
            } else {
                $stmt = $db_link->prepare("INSERT INTO Publisher (publisher_id, publisher_name, addr, tel, mail) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $publisher_id, $publisher_name, $address, $phone, $email);
                $stmt->execute();
                $stmt->close();

                header("Location: ../publisher_list.php");
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo $is_edit ? "修改出版社" : "新增出版社"; ?></title>
</head>
<body>
    <h1 align="center"><?php echo $is_edit ? "修改出版社資料" : "新增出版社"; ?></h1>

    <?php if (!empty($error)): ?>
        <p style="color:red;" align="center"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="post" align="center">
        <label>出版社編號：
            <input type="number" name="publisher_id" required value="<?php echo htmlspecialchars($publisher_id); ?>" <?php echo $is_edit ? 'readonly' : ''; ?>>
        </label><br><br>

        <label>出版社名稱：<input type="text" name="publisher_name" required value="<?php echo htmlspecialchars($publisher_name); ?>"></label><br><br>

        <label>地址：<input type="text" name="address" value="<?php echo htmlspecialchars($address); ?>"></label><br><br>

        <label>電話：<input type="text" name="phone" value="<?php echo htmlspecialchars($phone); ?>"></label><br><br>

        <label>Email：<input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>"></label><br><br>

        <input type="submit" value="<?php echo $is_edit ? "更新出版社" : "新增出版社"; ?>">
    </form>

    <p align="center"><a href="../publisher_list.php">← 返回出版社列表</a></p>
</body>
</html>
