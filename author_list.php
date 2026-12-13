<?php
session_start();
include("connmysql.php");
include("csrf.php");
include("includes/pagination.php");

// 排序參數
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'author_id';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$allowed_sort = ['author_id', 'author_name'];
$allowed_order = ['ASC', 'DESC'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'author_id';
if (!in_array($order, $allowed_order)) $order = 'ASC';

// 搜尋
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = '';
if ($search !== '') {
    $escaped = $db_link->real_escape_string($search);
    $search_sql = " WHERE a.author_name LIKE '%$escaped%'";
}

// 分頁設定
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start_from = ($page - 1) * $records_per_page;

// 查詢作者與出版社（帶分頁）
$sql = "SELECT a.*, p.publisher_name 
        FROM Author a
        LEFT JOIN Publisher p ON a.publisher_id = p.publisher_id
        $search_sql
        ORDER BY $sort_by $order
        LIMIT $start_from, $records_per_page";
$result = $db_link->query($sql);

// 計算總筆數
$total_query = "SELECT COUNT(*) AS total FROM Author a $search_sql";
$total_result = $db_link->query($total_query);
$total_records = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);
?>

<?php $page_title = "作者列表"; $active_nav = "author"; include("includes/header.php"); ?>

<div class="container">
    <h1 class="text-center mb-4">作者列表</h1>

    <!-- 搜尋表單 -->
    <form method="get" class="row g-2 mb-3 justify-content-center">
        <div class="col-auto">
            <input type="text" name="search" class="form-control" placeholder="搜尋作者名稱" value="<?= htmlspecialchars($search) ?>">
        </div>
        <input type="hidden" name="sort_by" value="<?= $sort_by ?>">
        <input type="hidden" name="order" value="<?= $order ?>">
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">搜尋</button>
        </div>
    </form>

    <!-- 排序表單 -->
    <form method="get" class="row g-2 mb-4 justify-content-center">
        <div class="col-auto">
            <select name="sort_by" class="form-select">
                <option value="author_id" <?= $sort_by=='author_id'?'selected':'' ?>>編號</option>
                <option value="author_name" <?= $sort_by=='author_name'?'selected':'' ?>>姓名</option>
            </select>
        </div>
        <div class="col-auto">
            <select name="order" class="form-select">
                <option value="ASC" <?= $order=='ASC'?'selected':'' ?>>升冪(A~Z)</option>
                <option value="DESC" <?= $order=='DESC'?'selected':'' ?>>降冪(Z~A)</option>
            </select>
        </div>
        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
        <div class="col-auto">
            <button type="submit" class="btn btn-secondary">排序</button>
        </div>
    </form>

    <!-- 作者表格 -->
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle text-center">
            <thead class="table-dark">
                <tr>
                    <th>編號</th>
                    <th>姓名</th>
                    <th>性別</th>
                    <th>生日</th>
                    <th>Email</th>
                    <th>簽約出版社</th>
                    <th>查看書籍</th>
                    <?php if(isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['author_id'] ?></td>
                        <td><?= htmlspecialchars($row['author_name']) ?></td>
                        <td><?= $row['sex'] ?></td>
                        <td><?= $row['birthdate'] ?></td>
                        <td><?= htmlspecialchars($row['mail']) ?></td>
                        <td><?= htmlspecialchars($row['publisher_name'] ?? '—') ?></td>
                        <td>
                            <a class="btn btn-sm btn-success" href="book/book_author.php?author_id=<?= $row['author_id'] ?>">查看作品</a>
                        </td>
                        <?php if(isset($_SESSION['admin_id'])): ?>
                        <td>
                            <a href="add/add_author.php?author_id=<?= $row['author_id'] ?>" class="btn btn-sm btn-warning">修改</a>
                            <form method="post" action="add/delete_author.php" class="d-inline" onsubmit="return confirm('確定要刪除該作者嗎？')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="author_id" value="<?= $row['author_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">刪除</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <?php render_pagination($page, $total_pages, ['sort_by' => $sort_by, 'order' => $order, 'search' => $search]); ?>
</div>

<?php include("includes/footer.php"); ?>
