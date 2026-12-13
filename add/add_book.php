<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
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
$error = '';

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
    // 修改模式以網址上的 book_id 為準；新增模式取表單輸入的 book_id
    if (!$is_edit) {
        $book_id = isset($_POST['book_id']) ? trim($_POST['book_id']) : '';
    }
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $publish_date = isset($_POST['publish_date']) ? trim($_POST['publish_date']) : '';
    $publisher_id = isset($_POST['publisher_id']) ? intval($_POST['publisher_id']) : 0;
    $author_ids = isset($_POST['authors']) ? array_unique(array_map('intval', (array)$_POST['authors'])) : [];
    $category_ids = isset($_POST['categories']) ? array_unique(array_map('intval', (array)$_POST['categories'])) : [];
    // 驗證失敗時，表單保留使用者的選擇
    $selected_authors = $author_ids;
    $selected_categories = $category_ids;

    // 伺服器端驗證（不能只靠表單的 required）
    $date = DateTime::createFromFormat('Y-m-d', $publish_date);
    if (!ctype_digit((string)$book_id) || intval($book_id) <= 0) {
        $error = "書籍 ID 必須是大於 0 的整數";
    } elseif ($title === '') {
        $error = "書名不可空白";
    } elseif (!$date || $date->format('Y-m-d') !== $publish_date) {
        $error = "出版日期格式不正確";
    } else {
        $book_id = intval($book_id);

        $stmt = $db_link->prepare("SELECT COUNT(*) FROM Publisher WHERE publisher_id = ?");
        $stmt->bind_param("i", $publisher_id);
        $stmt->execute();
        $stmt->bind_result($publisher_exists);
        $stmt->fetch();
        $stmt->close();

        $stmt = $db_link->prepare("SELECT COUNT(*) FROM Book WHERE book_id = ?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $stmt->bind_result($book_exists);
        $stmt->fetch();
        $stmt->close();

        if (!$publisher_exists) {
            $error = "請選擇有效的出版社";
        } elseif ($is_edit && !$book_exists) {
            $error = "找不到要修改的書籍";
        } elseif (!$is_edit && $book_exists) {
            $error = "此書籍 ID 已存在，請重新輸入";
        }
    }

    if ($error === '') {
        // 書籍、作者、分類用交易一起寫入：任何一步失敗就全部還原，不會只存一半
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $db_link->begin_transaction();

            if ($is_edit) {
                $stmt = $db_link->prepare("UPDATE Book SET title=?, publish_date=?, publisher_id=? WHERE book_id=?");
                $stmt->bind_param("ssii", $title, $publish_date, $publisher_id, $book_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $db_link->prepare("DELETE FROM Writes WHERE book_id = ?");
                $stmt->bind_param("i", $book_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $db_link->prepare("DELETE FROM Classify WHERE book_id = ?");
                $stmt->bind_param("i", $book_id);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $db_link->prepare("INSERT INTO Book (book_id, title, publish_date, publisher_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("issi", $book_id, $title, $publish_date, $publisher_id);
                $stmt->execute();
                $stmt->close();
            }

            $stmt = $db_link->prepare("INSERT INTO Writes (author_id, book_id) VALUES (?, ?)");
            foreach ($author_ids as $aid) {
                $stmt->bind_param("ii", $aid, $book_id);
                $stmt->execute();
            }
            $stmt->close();

            $stmt = $db_link->prepare("INSERT INTO Classify (book_id, category_id) VALUES (?, ?)");
            foreach ($category_ids as $cid) {
                $stmt->bind_param("ii", $book_id, $cid);
                $stmt->execute();
            }
            $stmt->close();

            $db_link->commit();
            mysqli_report(MYSQLI_REPORT_OFF);
            header("Location: ../index.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $db_link->rollback();
            $error = "儲存失敗，資料未變更（可能是選擇的作者或分類已不存在）";
        }
        mysqli_report(MYSQLI_REPORT_OFF);
    }
}
?>

<?php
$page_title = $is_edit ? "修改書籍" : "新增書籍";
include("../includes/header.php");
?>
<div class="container mt-5">
    <h2 class="text-center mb-4"><?php echo $is_edit ? "修改書籍資料" : "新增書籍"; ?></h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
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

<?php include("../includes/footer.php"); ?>
