<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include("connmysql.php");
include("csrf.php");

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_verify();
    $current_password = (string)filter_input(INPUT_POST, 'current_password');
    $new_password = (string)filter_input(INPUT_POST, 'new_password');
    $confirm_password = (string)filter_input(INPUT_POST, 'confirm_password');

    // 取得目前帳號的密碼雜湊
    $stmt = $db_link->prepare("SELECT password FROM Admin WHERE admin_id = ?");
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();
    $stmt->bind_result($password_hash);
    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        $error = "找不到目前登入的帳號，請重新登入";
    } elseif (!password_verify($current_password, $password_hash)) {
        $error = "目前密碼錯誤";
    } elseif (strlen($new_password) < 8) {
        $error = "新密碼至少需要 8 個字元";
    } elseif ($new_password !== $confirm_password) {
        $error = "兩次輸入的新密碼不一致";
    } elseif ($new_password === $current_password) {
        $error = "新密碼不可與目前密碼相同";
    } else {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db_link->prepare("UPDATE Admin SET password = ? WHERE admin_id = ?");
        $stmt->bind_param("si", $new_hash, $_SESSION['admin_id']);
        if ($stmt->execute()) {
            // 密碼變更後換一組 session ID
            session_regenerate_id(true);
            $success = "密碼已更新，下次登入請使用新密碼";
        } else {
            $error = "更新失敗，請稍後再試";
        }
        $stmt->close();
    }
}

$page_title = "修改密碼";
include("includes/header.php");
?>
<div class="container mt-5">
    <h2 class="text-center mb-4">修改管理員密碼</h2>

    <div class="row justify-content-center">
        <div class="col-md-5">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success text-center"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>
                <p class="text-muted">帳號：<?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
                <div class="mb-3">
                    <label class="form-label">目前密碼</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">新密碼（至少 8 個字元）</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">再次輸入新密碼</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="text-center">
                    <button type="submit" class="btn btn-primary">更新密碼</button>
                    <a href="index.php" class="btn btn-secondary ms-2">返回首頁</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
