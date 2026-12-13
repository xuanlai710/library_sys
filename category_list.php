<?php
session_start();
include("connmysql.php");
include("csrf.php");

// 取得排序依據與方式（預設用 category_id 升冪）
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'category_id';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

$allowed_sort = ['category_id', 'category_name'];
$allowed_order = ['ASC', 'DESC'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'category_id';
if (!in_array($order, $allowed_order)) $order = 'ASC';

// 搜尋關鍵字
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$search_sql = '';
if ($keyword !== '') {
    $safe_keyword = $db_link->real_escape_string($keyword);
    $search_sql = "WHERE category_name LIKE '%$safe_keyword%'";
}

// 分頁設定
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start_from = ($page - 1) * $records_per_page;

// 查詢 SQL
$sql = "SELECT * FROM Category $search_sql ORDER BY $sort_by $order LIMIT $start_from, $records_per_page";
$result = $db_link->query($sql);

// 計算總筆數
$total_result = $db_link->query("SELECT COUNT(*) AS total FROM Category $search_sql");
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $records_per_page);
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>分類列表</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- 導覽列 -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">圖書管理系統</a>
        <div>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="index.php">書籍清單</a></li>
                <li class="nav-item"><a class="nav-link" href="author_list.php">作者列表</a></li>
                <li class="nav-item"><a class="nav-link" href="publisher_list.php">出版社列表</a></li>
                <li class="nav-item"><a class="nav-link active" href="category_list.php">分類列表</a></li>
            </ul>
        </div>
        <div>
            <?php if (isset($_SESSION['admin_id'])): ?>
                <a class="btn btn-outline-light btn-sm" href="add/add_book.php">新增書籍</a>
                <a class="btn btn-outline-light btn-sm" href="add/add_author.php">新增作者</a>
                <a class="btn btn-outline-light btn-sm" href="add/add_publisher.php">新增出版社</a>
                <a class="btn btn-outline-light btn-sm" href="add/add_category.php">新增分類</a>
                <a class="btn btn-danger btn-sm" href="admin_logout.php">登出</a>
            <?php else: ?>
                <a class="btn btn-warning btn-sm" href="admin_login.php">管理員登入</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">
    <h1 class="text-center mb-4">分類列表</h1>

    <!-- 搜尋 -->
    <form method="get" class="row g-2 mb-3 justify-content-center">
        <div class="col-auto">
            <input type="text" name="keyword" class="form-control" placeholder="輸入分類名稱搜尋" value="<?= htmlspecialchars($keyword) ?>">
        </div>
        <input type="hidden" name="sort_by" value="<?= $sort_by ?>">
        <input type="hidden" name="order" value="<?= $order ?>">
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">搜尋</button>
        </div>
    </form>

    <!-- 排序 -->
    <form method="get" class="row g-2 mb-4 justify-content-center">
        <div class="col-auto">
            <select name="sort_by" class="form-select">
                <option value="category_id" <?= $sort_by=='category_id' ? 'selected':'' ?>>編號</option>
                <option value="category_name" <?= $sort_by=='category_name' ? 'selected':'' ?>>名稱</option>
            </select>
        </div>
        <div class="col-auto">
            <select name="order" class="form-select">
                <option value="ASC" <?= $order=='ASC' ? 'selected':'' ?>>升冪(A~Z)</option>
                <option value="DESC" <?= $order=='DESC' ? 'selected':'' ?>>降冪(Z~A)</option>
            </select>
        </div>
        <input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword) ?>">
        <div class="col-auto">
            <button type="submit" class="btn btn-secondary">排序</button>
        </div>
    </form>

    <!-- 資料表格 -->
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle text-center">
            <thead class="table-dark">
                <tr>
                    <th>編號</th>
                    <th>分類名稱</th>
                    <th>查看書籍</th>
                    <?php if(isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['category_id'] ?></td>
                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                    <td><a class="btn btn-sm btn-success" href="book/book_category.php?category_id=<?= $row['category_id'] ?>">查看書籍</a></td>
                    <?php if(isset($_SESSION['admin_id'])): ?>
                    <td>
                        <a href="add/add_category.php?category_id=<?= $row['category_id'] ?>" class="btn btn-sm btn-warning">修改</a>
                        <form method="post" action="add/delete_category.php" class="d-inline" onsubmit="return confirm('確定要刪除這個分類嗎？')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="category_id" value="<?= $row['category_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">刪除</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- 分頁 -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php if($page>1): ?>
                <li class="page-item"><a class="page-link" href="?page=1&sort_by=<?= $sort_by ?>&order=<?= $order ?>&keyword=<?= urlencode($keyword) ?>">« 首頁</a></li>
                <li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>&sort_by=<?= $sort_by ?>&order=<?= $order ?>&keyword=<?= urlencode($keyword) ?>">← 上一頁</a></li>
            <?php else: ?>
                <li class="page-item disabled"><span class="page-link">« 首頁</span></li>
                <li class="page-item disabled"><span class="page-link">← 上一頁</span></li>
            <?php endif; ?>

            <li class="page-item disabled"><span class="page-link">第 <?= $page ?> 頁 / 共 <?= $total_pages ?> 頁</span></li>

            <?php if($page<$total_pages): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&sort_by=<?= $sort_by ?>&order=<?= $order ?>&keyword=<?= urlencode($keyword) ?>">下一頁 →</a></li>
                <li class="page-item"><a class="page-link" href="?page=<?= $total_pages ?>&sort_by=<?= $sort_by ?>&order=<?= $order ?>&keyword=<?= urlencode($keyword) ?>">末頁 »</a></li>
            <?php else: ?>
                <li class="page-item disabled"><span class="page-link">下一頁 →</span></li>
                <li class="page-item disabled"><span class="page-link">末頁 »</span></li>
            <?php endif; ?>
        </ul>
    </nav>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
