<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");

$is_edit = false;
$author_id = '';
$author_name = '';
$sex = '';
$birthdate = '';
$mail = '';
$publisher_id = '';
$error = '';

// 如果有帶 author_id，進入修改模式，載入作者資料
if (isset($_GET['author_id'])) {
    $is_edit = true;
    $author_id = intval($_GET['author_id']);

    $stmt = $db_link->prepare("SELECT author_name, sex, birthdate, mail, publisher_id FROM Author WHERE author_id = ?");
    $stmt->bind_param("i", $author_id);
    $stmt->execute();
    $stmt->bind_result($author_name, $sex, $birthdate, $mail, $publisher_id);
    $stmt->fetch();
    $stmt->close();
}

// 處理表單送出
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $author_id = isset($_POST['author_id']) ? intval($_POST['author_id']) : 0;
    $author_name = trim($_POST['author_name']);
    $sex = $_POST['sex'];
    $birthdate = $_POST['birthdate'];
    $mail = trim($_POST['mail']);
    $publisher_id = intval($_POST['publisher_id']);

    if ($author_id <= 0) {
        $error = "作者編號為必填且須大於0";
    } elseif ($author_name === '') {
        $error = "作者名稱為必填";
    } elseif ($sex === '') {
        $error = "性別為必填";
    } elseif ($publisher_id <= 0) {
        $error = "請選擇簽約出版社";
    } else {
        if ($is_edit) {
            // 修改作者資料
            $stmt = $db_link->prepare("UPDATE Author SET author_name=?, sex=?, birthdate=?, mail=?, publisher_id=? WHERE author_id=?");
            $stmt->bind_param("ssssii", $author_name, $sex, $birthdate, $mail, $publisher_id, $author_id);
            $stmt->execute();
            $stmt->close();

            header("Location: ../author_list.php");
            exit();
        } else {
            // 新增前先檢查 author_id 是否已存在
            $stmt = $db_link->prepare("SELECT COUNT(*) FROM Author WHERE author_id = ?");
            $stmt->bind_param("i", $author_id);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();

            if ($count > 0) {
                $error = "作者編號已存在，請輸入不同的編號";
            } else {
                // 新增作者資料
                $stmt = $db_link->prepare("INSERT INTO Author (author_id, author_name, sex, birthdate, mail, publisher_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssi", $author_id, $author_name, $sex, $birthdate, $mail, $publisher_id);
                $stmt->execute();
                $stmt->close();

                header("Location: ../author_list.php");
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
    <title><?php echo $is_edit ? "修改作者" : "新增作者"; ?></title>
</head>
<body>
    <h1 align="center"><?php echo $is_edit ? "修改作者資料" : "新增作者"; ?></h1>

    <?php if (!empty($error)): ?>
        <p style="color:red;" align="center"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="post" align="center">
        <label>作者編號：<input type="number" name="author_id" required value="<?php echo htmlspecialchars($author_id); ?>" <?php echo $is_edit ? 'readonly' : ''; ?>></label><br><br>

        <label>作者名稱：<input type="text" name="author_name" required value="<?php echo htmlspecialchars($author_name); ?>"></label><br><br>

        <label>性別：
            <select name="sex" required>
                <option value="">請選擇</option>
                <option value="M" <?php if ($sex === "M") echo "selected"; ?>>男</option>
                <option value="F" <?php if ($sex === "F") echo "selected"; ?>>女</option>
                <option value="O" <?php if ($sex === "O") echo "selected"; ?>>其他</option>
            </select>
        </label><br><br>

        <label>生日：<input type="date" name="birthdate" value="<?php echo htmlspecialchars($birthdate); ?>"></label><br><br>

        <label>Email：<input type="email" name="mail" value="<?php echo htmlspecialchars($mail); ?>"></label><br><br>

        <label>簽約出版社：
            <select name="publisher_id" required>
                <option value="">請選擇</option>
                <?php
                    $result = $db_link->query("SELECT publisher_id, publisher_name FROM Publisher");
                    while ($row = $result->fetch_assoc()) {
                        $selected = ($publisher_id == $row['publisher_id']) ? "selected" : "";
                        echo "<option value='{$row['publisher_id']}' $selected>" . htmlspecialchars($row['publisher_name']) . "</option>";
                    }
                ?>
            </select>
        </label><br><br>

        <?php if ($is_edit): ?>
            <input type="hidden" name="author_id" value="<?php echo $author_id; ?>">
        <?php endif; ?>

        <input type="submit" value="<?php echo $is_edit ? "更新作者" : "新增作者"; ?>">
    </form>

    <p align="center"><a href="../author_list.php">← 返回作者列表</a></p>
</body>
</html>
