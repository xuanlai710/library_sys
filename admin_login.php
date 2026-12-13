<?php
session_start();
include("connmysql.php");

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // filter_input：欄位不存在或被竄改成陣列時回傳 null/false，轉成字串後就是空字串，不會出現 PHP 警告
    $username = trim((string)filter_input(INPUT_POST, 'username'));
    $password = (string)filter_input(INPUT_POST, 'password');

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
                // 防止 session fixation：登入成功後換一組新的 session ID，
                // 並清除登入前的 CSRF token，讓登入後重新產生
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body {
        background: linear-gradient(to right, #539fecff, #c1d1ecff);
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .card {
        background-color: rgba(255, 255, 255, 0.95);
        border-radius: 15px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    }
    .card-header {
        background-color: #13346dff !important;
        color: white !important;
        border-radius: 15px 15px 0 0;
    }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header text-center">
                    <h4>管理員登入</h4>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="post" action="admin_login.php">
                        <div class="mb-3">
                            <label class="form-label">帳號</label>
                            <input type="text" name="username" class="form-control" placeholder="請輸入帳號" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">密碼</label>
                            <input type="password" name="password" class="form-control" placeholder="請輸入密碼" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">登入</button>
                        </div>
                    </form>
                    <div class="text-center mt-3">
                        <a href="index.php" class="text-decoration-none">返回首頁</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
