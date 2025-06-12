<?php
session_start();
include("connmysql.php");

$error = '';
//12345
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username === '' || $password === '') {
        $error = '請輸入帳號與密碼';
    } else {
        $sql = "SELECT admin_id, username, password FROM Admin WHERE username = ?";
        $stmt = $db_link->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['admin_id'] = $row['admin_id'];
                $_SESSION['admin_username'] = $row['username'];
                header("Location: index.php");
                exit();
            } else {
                $error = '密碼錯誤';
            }
        } else {
            $error = '查無此帳號';
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>管理員登入</title>
</head>
<body>
    <h1 align="center">管理員登入</h1>
    <?php if ($error): ?>
        <p style="color:red; text-align:center;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>
    <form method="post" action="admin_login.php" style="text-align:center;">
        <label>帳號：<input type="text" name="username" required></label><br><br>
        <label>密碼：<input type="password" name="password" required></label><br><br>
        <input type="submit" value="登入">
    </form>
</body>
</html>
