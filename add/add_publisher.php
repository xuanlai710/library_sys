<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");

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
    csrf_verify();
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
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h2 class="text-center mb-4"><?php echo $is_edit ? "修改出版社資料" : "新增出版社"; ?></h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">出版社編號</label>
                    <input type="number" name="publisher_id" class="form-control" required 
                        value="<?php echo htmlspecialchars($publisher_id); ?>" 
                        <?php echo $is_edit ? 'readonly' : ''; ?>>
                </div>

                <div class="mb-3">
                    <label class="form-label">出版社名稱</label>
                    <input type="text" name="publisher_name" class="form-control" required 
                        value="<?php echo htmlspecialchars($publisher_name); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">地址</label>
                    <input type="text" name="address" class="form-control" 
                        value="<?php echo htmlspecialchars($address); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">電話</label>
                    <input type="text" name="phone" class="form-control" 
                        value="<?php echo htmlspecialchars($phone); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" 
                        value="<?php echo htmlspecialchars($email); ?>">
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $is_edit ? "更新出版社" : "新增出版社"; ?>
                    </button>
                    <a href="../publisher_list.php" class="btn btn-secondary ms-2">返回列表</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

