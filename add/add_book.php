<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include("../connmysql.php");
include("../csrf.php");

$is_edit = false;//預設是新增
$book_id = '';
$title = '';
$publish_date = '';
$publisher_id = '';
$selected_authors = [];
$selected_categories = [];

if (isset($_GET['book_id'])) {
    $is_edit = true;
    $book_id = intval($_GET['book_id']);

    $stmt = $db_link->prepare("SELECT title, publish_date, publisher_id FROM Book WHERE book_id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $stmt->bind_result($title, $publish_date, $publisher_id);
    $stmt->fetch();
    $stmt->close();

    $result = $db_link->query("SELECT author_id FROM Writes WHERE book_id = $book_id");
    while ($row = $result->fetch_assoc()) {
        $selected_authors[] = $row['author_id'];
    }

    $result = $db_link->query("SELECT category_id FROM Classify WHERE book_id = $book_id");
    while ($row = $result->fetch_assoc()) {
        $selected_categories[] = $row['category_id'];
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_verify();
    $title = trim($_POST['title']);
    $publish_date = $_POST['publish_date'];
    $publisher_id = intval($_POST['publisher_id']);
    $author_ids = isset($_POST['authors']) ? $_POST['authors'] : [];
    $category_ids = isset($_POST['categories']) ? $_POST['categories'] : [];

    if (isset($_POST['book_id']) && $_POST['book_id'] !== '') {
        $book_id = intval($_POST['book_id']);

        if (isset($_POST['is_edit']) && $_POST['is_edit'] === '1') {
            // 修改模式
            $stmt = $db_link->prepare("UPDATE Book SET title=?, publish_date=?, publisher_id=? WHERE book_id=?");
            $stmt->bind_param("ssii", $title, $publish_date, $publisher_id, $book_id);
            $stmt->execute();
            $stmt->close();

            $db_link->query("DELETE FROM Writes WHERE book_id = $book_id");
            $db_link->query("DELETE FROM Classify WHERE book_id = $book_id");

        } else {
            // 新增模式（手動輸入 book_id）
            // 檢查是否重複
            $check = $db_link->prepare("SELECT COUNT(*) FROM Book WHERE book_id = ?");
            $check->bind_param("i", $book_id);
            $check->execute();
            $check->bind_result($exists);
            $check->fetch();
            $check->close();

            if ($exists > 0) {
                echo "<script>alert('錯誤：此 book_id 已存在，請重新輸入'); window.history.back();</script>";
                exit();
            }

            $stmt = $db_link->prepare("INSERT INTO Book (book_id, title, publish_date, publisher_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("issi", $book_id, $title, $publish_date, $publisher_id);
            $stmt->execute();
            $stmt->close();
        }

        foreach ($author_ids as $aid) {
            $aid = intval($aid);
            $db_link->query("INSERT INTO Writes (author_id, book_id) VALUES ($aid, $book_id)");
        }

        foreach ($category_ids as $cid) {
            $cid = intval($cid);
            $db_link->query("INSERT INTO Classify (book_id, category_id) VALUES ($book_id, $cid)");
        }

        header("Location: ../index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo $is_edit ? "修改書籍" : "新增書籍"; ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h2 class="text-center mb-4"><?php echo $is_edit ? "修改書籍資料" : "新增書籍"; ?></h2>
    <!-- container + row justify-content-center 將表單置中 -->
    <div class="row justify-content-center">
        <div class="col-md-8">
            <form method="post">
                <?= csrf_field() ?>
                <?php if (!$is_edit): ?>
                    <div class="mb-3">
                        <label class="form-label">書籍 ID（不可重複）</label>
                        <input type="number" name="book_id" class="form-control" required value="<?php echo htmlspecialchars($book_id); ?>">
                    </div>
                <?php else: ?>
                    <input type="hidden" name="book_id" value="<?php echo $book_id; ?>">
                    <input type="hidden" name="is_edit" value="1">
                    <p class="mb-3">書籍 ID：<?php echo $book_id; ?></p>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">書名</label>
                    <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($title); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">出版日期</label>
                    <input type="date" name="publish_date" class="form-control" required value="<?php echo htmlspecialchars($publish_date); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">出版社</label>
                    <select name="publisher_id" class="form-select" required>
                        <option value="">請選擇</option>
                        <?php
                        $result = $db_link->query("SELECT publisher_id, publisher_name FROM Publisher");
                        while ($row = $result->fetch_assoc()) {
                            $selected = ($publisher_id == $row['publisher_id']) ? 'selected' : '';
                            echo "<option value='{$row['publisher_id']}' $selected>" . htmlspecialchars($row['publisher_name']) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">作者（可多選）</label>
                    <select name="authors[]" class="form-select" multiple size="5">
                        <?php
                        $result = $db_link->query("SELECT author_id, author_name FROM Author");
                        while ($row = $result->fetch_assoc()) {
                            $aid = $row['author_id'];
                            $aname = htmlspecialchars($row['author_name']);
                            $selected = in_array($aid, $selected_authors) ? 'selected' : '';
                            echo "<option value='$aid' $selected>$aname</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">分類（可多選）</label>
                    <select name="categories[]" class="form-select" multiple size="5">
                        <?php
                        $result = $db_link->query("SELECT category_id, category_name FROM Category");
                        while ($row = $result->fetch_assoc()) {
                            $cid = $row['category_id'];
                            $cname = htmlspecialchars($row['category_name']);
                            $selected = in_array($cid, $selected_categories) ? 'selected' : '';
                            echo "<option value='$cid' $selected>$cname</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $is_edit ? "更新書籍" : "新增書籍"; ?>
                    </button>
                    <a href="../index.php" class="btn btn-secondary ms-2">返回列表</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
