<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");

$error = "";
$category_id = "";
$category_name = "";
$isEdit = false;

// 若帶有 id 參數，表示是「修改」模式
if (isset($_GET['id'])) {
    $isEdit = true;
    $category_id = intval($_GET['id']);
    $stmt = $db_link->prepare("SELECT category_name FROM category WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $stmt->bind_result($category_name);
    if (!$stmt->fetch()) {
        $error = "找不到對應分類資料！";
        $isEdit = false;
    }
    $stmt->close();
}

// 若為表單提交
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_verify();
    $category_id = trim($_POST["category_id"]);
    $category_name = trim($_POST["category_name"]);
    $original_id = isset($_POST['original_id']) ? intval($_POST['original_id']) : null;

    if (empty($category_id) || empty($category_name)) {
        $error = "分類代號與名稱皆不可空白！";
    } elseif (!is_numeric($category_id)) {
        $error = "分類代號必須是數字！";
    } else {
        if ($isEdit) {
            // 檢查是否有重複的 ID（除了自己）
            $stmt = $db_link->prepare("SELECT COUNT(*) FROM category WHERE category_id = ? AND category_id != ?");
            $stmt->bind_param("ii", $category_id, $original_id);
            $stmt->execute();
            $stmt->bind_result($id_count);
            $stmt->fetch();
            $stmt->close();

            if ($id_count > 0) {
                $error = "分類代號已被其他分類使用！";
            } else {
                // 執行更新
                $stmt = $db_link->prepare("UPDATE category SET category_id = ?, category_name = ? WHERE category_id = ?");
                $stmt->bind_param("isi", $category_id, $category_name, $original_id);
                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: ../category_list.php");
                    exit();
                } else {
                    $error = "修改失敗：" . $stmt->error;
                    $stmt->close();
                }
            }
        } else {
            // 新增模式
            $stmt = $db_link->prepare("SELECT COUNT(*) FROM category WHERE category_id = ?");
            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $stmt->bind_result($id_count);
            $stmt->fetch();
            $stmt->close();

            if ($id_count > 0) {
                $error = "分類代號已存在，請使用其他代號！";
            } else {
                $stmt = $db_link->prepare("INSERT INTO category (category_id, category_name) VALUES (?, ?)");
                $stmt->bind_param("is", $category_id, $category_name);
                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: ../category_list.php");
                    exit();
                } else {
                    $error = "新增失敗：" . $stmt->error;
                    $stmt->close();
                }
            }
        }
    }
}
?>

<<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo $isEdit ? '修改分類' : '新增分類'; ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h2 class="text-center mb-4"><?php echo $isEdit ? '修改分類資料' : '新增書籍分類'; ?></h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <form method="post" action="add_category.php<?php echo $isEdit ? '?id=' . $category_id : ''; ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">分類代號</label>
                    <input type="text" name="category_id" class="form-control" 
                        value="<?php echo htmlspecialchars($category_id); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">分類名稱</label>
                    <input type="text" name="category_name" class="form-control" 
                        value="<?php echo htmlspecialchars($category_name); ?>" required>
                </div>

                <?php if ($isEdit): ?>
                    <input type="hidden" name="original_id" value="<?php echo htmlspecialchars($category_id); ?>">
                <?php endif; ?>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $isEdit ? '更新分類' : '新增分類'; ?>
                    </button>
                    <a href="../category_list.php" class="btn btn-secondary ms-2">返回列表</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

