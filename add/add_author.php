<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");

// 即時檢查作者編號是否重複（供下方 jQuery 呼叫），回傳 taken 或 available
if (isset($_GET['check_id'])) {
    $check_id = intval($_GET['check_id']);
    $stmt = $db_link->prepare("SELECT COUNT(*) FROM Author WHERE author_id = ?");
    $stmt->bind_param("i", $check_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    echo $count > 0 ? 'taken' : 'available';
    exit();
}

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
    csrf_verify();
    $author_id = isset($_POST['author_id']) ? intval($_POST['author_id']) : 0;
    // filter_input：欄位不存在或被竄改成陣列時回傳 null/false，轉成字串後就是空字串，不會出現 PHP 警告
    $author_name = trim((string)filter_input(INPUT_POST, 'author_name'));
    $sex = (string)filter_input(INPUT_POST, 'sex');
    $birthdate = trim((string)filter_input(INPUT_POST, 'birthdate'));
    $mail = trim((string)filter_input(INPUT_POST, 'mail'));
    $publisher_id = intval(filter_input(INPUT_POST, 'publisher_id'));

    // 生日必須是真實存在的日期（資料庫欄位不可為空，非嚴格模式下錯誤日期會被存成 0000-00-00）
    $date = DateTime::createFromFormat('Y-m-d', $birthdate);
    $birthdate_ok = $date && $date->format('Y-m-d') === $birthdate;

    // 確認簽約出版社存在
    $stmt = $db_link->prepare("SELECT COUNT(*) FROM Publisher WHERE publisher_id = ?");
    $stmt->bind_param("i", $publisher_id);
    $stmt->execute();
    $stmt->bind_result($publisher_exists);
    $stmt->fetch();
    $stmt->close();

    if ($author_id <= 0) {
        $error = "作者編號為必填且須大於0";
    } elseif ($author_name === '') {
        $error = "作者名稱為必填";
    } elseif (!in_array($sex, ['M', 'F', 'O'], true)) {
        $error = "請選擇性別";
    } elseif (!$birthdate_ok) {
        $error = "請輸入正確的生日";
    } elseif ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $error = "Email 格式不正確";
    } elseif (!$publisher_exists) {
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
<?php
$page_title = $is_edit ? "修改作者" : "新增作者";
include("../includes/header.php");
?>
<div class="container mt-5">
    <h2 class="text-center mb-4"><?php echo $is_edit ? "修改作者資料" : "新增作者"; ?></h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" class="mx-auto" style="max-width:500px;">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label">作者編號</label>
            <input type="number" id="author_id" name="author_id" class="form-control" required value="<?php echo htmlspecialchars($author_id); ?>" <?php echo $is_edit ? 'readonly' : ''; ?>>
            <div id="author_id_feedback" class="form-text text-danger"></div>
        </div>

        <div class="mb-3">
            <label class="form-label">作者名稱</label>
            <input type="text" name="author_name" class="form-control" required value="<?php echo htmlspecialchars($author_name); ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">性別</label>
            <select name="sex" class="form-select" required>
                <option value="">請選擇</option>
                <option value="M" <?php if ($sex === "M") echo "selected"; ?>>男</option>
                <option value="F" <?php if ($sex === "F") echo "selected"; ?>>女</option>
                <option value="O" <?php if ($sex === "O") echo "selected"; ?>>其他</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">生日</label>
            <input type="date" name="birthdate" class="form-control" required value="<?php echo htmlspecialchars($birthdate); ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="mail" class="form-control" value="<?php echo htmlspecialchars($mail); ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">簽約出版社</label>
            <select name="publisher_id" class="form-select" required>
                <option value="">請選擇</option>
                <?php
                    $result = $db_link->query("SELECT publisher_id, publisher_name FROM Publisher");
                    while ($row = $result->fetch_assoc()) {
                        $selected = ($publisher_id == $row['publisher_id']) ? "selected" : "";
                        echo "<option value='{$row['publisher_id']}' $selected>" . htmlspecialchars($row['publisher_name']) . "</option>";
                    }
                ?>
            </select>
        </div>

        <?php if ($is_edit): ?>
            <input type="hidden" name="author_id" value="<?php echo $author_id; ?>">
        <?php endif; ?>

        <button type="submit" class="btn btn-primary w-100"><?php echo $is_edit ? "更新作者" : "新增作者"; ?></button>
    </form>

    <p class="text-center mt-3"><a href="../author_list.php">← 返回作者列表</a></p>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
$(document).ready(function() {
    $('#author_id').on('input', function() {
        var author_id = $(this).val();
        if(author_id === '' || <?php echo $is_edit ? 'true' : 'false'; ?>) {
            $('#author_id_feedback').text('');
            return;
        }

        $.get('add_author.php', { check_id: author_id }, function(data) {
            if(data === 'taken') {
                $('#author_id_feedback').text('此作者 ID 已存在，請使用其他 ID');
            } else {
                $('#author_id_feedback').text('');
            }
        });
    });
});
</script>
<?php include("../includes/footer.php"); ?>
