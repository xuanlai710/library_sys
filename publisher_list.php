<?php
session_start();
include("connmysql.php");
include("csrf.php");

// 排序參數處理
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'publisher_id';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

$allowed_sort = ['publisher_id', 'publisher_name'];
$allowed_order = ['ASC', 'DESC'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'publisher_id';
if (!in_array($order, $allowed_order)) $order = 'ASC';

// 搜尋參數
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = '';
if ($search !== '') {
    $safe_search = $db_link->real_escape_string($search);
    $search_sql = "WHERE publisher_name LIKE '%$safe_search%'";
}

// 分頁設定
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$start_from = ($page - 1) * $records_per_page;

// 查詢語句
$sql = "SELECT * 
    FROM Publisher $search_sql 
    ORDER BY $sort_by $order 
    LIMIT $start_from, $records_per_page";
$result = $db_link->query($sql);

// 計算總筆數
$count_result = $db_link->query("SELECT COUNT(*) AS total FROM Publisher $search_sql");
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>出版社列表</title>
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
                    <li class="nav-item"><a class="nav-link active" href="publisher_list.php">出版社列表</a></li>
                    <li class="nav-item"><a class="nav-link" href="category_list.php">分類列表</a></li>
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
        <h1 class="text-center mb-4">出版社列表</h1>

        <!-- 搜尋表單 -->
        <form method="get" class="row g-2 mb-3 justify-content-center">
            <div class="col-auto">
                <input type="text" name="search" class="form-control" placeholder="搜尋出版社名稱" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <input type="hidden" name="sort_by" value="<?php echo $sort_by; ?>">
            <input type="hidden" name="order" value="<?php echo $order; ?>">
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">搜尋</button>
            </div>
        </form>

        <!-- 排序表單 -->
        <form method="get" class="row g-2 mb-4 justify-content-center">
            <div class="col-auto">
                <select name="sort_by" class="form-select">
                    <option value="publisher_id" <?php if ($sort_by=='publisher_id') echo 'selected'; ?>>編號</option>
                    <option value="publisher_name" <?php if ($sort_by=='publisher_name') echo 'selected'; ?>>名稱</option>
                </select>
            </div>
            <div class="col-auto">
                <select name="order" class="form-select">
                    <option value="ASC" <?php if ($order=='ASC') echo 'selected'; ?>>升冪(A~Z)</option>
                    <option value="DESC" <?php if ($order=='DESC') echo 'selected'; ?>>降冪(Z~A)</option>
                </select>
            </div>
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary">排序</button>
            </div>
        </form>

        <!-- 資料表 -->
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle text-center">
                <thead class="table-dark">
                    <tr>
                        <th>編號</th>
                        <th>名稱</th>
                        <th>電話</th>
                        <th>Email</th>
                        <th>地址</th>
                        <th>查看出版書籍</th>
                        <?php if (isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['publisher_id'] ?></td>
                        <td><?= htmlspecialchars($row['publisher_name']) ?></td>
                        <td><?= htmlspecialchars($row['tel']) ?></td>
                        <td><?= htmlspecialchars($row['mail']) ?></td>
                        <td><?= htmlspecialchars($row['addr']) ?></td>
                        <td>
                            <a class="btn btn-sm btn-success" href="book/book_publisher.php?publisher_id=<?= $row['publisher_id'] ?>">查看作品</a>
                        </td>
                        <?php if (isset($_SESSION['admin_id'])): ?>
                        <td>
                            <a href="add/add_publisher.php?publisher_id=<?= $row['publisher_id'] ?>" class="btn btn-sm btn-warning">修改</a>
                            <form method="post" action="add/delete_publisher.php" class="d-inline" onsubmit="return confirm('確定要刪除該出版社嗎？')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="publisher_id" value="<?= $row['publisher_id'] ?>">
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
                    <li class="page-item"><a class="page-link" href="?page=1&sort_by=<?= $sort_by ?>&order=<?= $order ?>&search=<?= urlencode($search) ?>">« 首頁</a></li>
                    <li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>&sort_by=<?= $sort_by ?>&order=<?= $order ?>&search=<?= urlencode($search) ?>">← 上一頁</a></li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">« 首頁</span></li>
                    <li class="page-item disabled"><span class="page-link">← 上一頁</span></li>
                <?php endif; ?>

                <li class="page-item disabled"><span class="page-link">第 <?= $page ?> 頁 / 共 <?= $total_pages ?> 頁</span></li>

                <?php if($page<$total_pages): ?>
                    <li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&sort_by=<?= $sort_by ?>&order=<?= $order ?>&search=<?= urlencode($search) ?>">下一頁 →</a></li>
                    <li class="page-item"><a class="page-link" href="?page=<?= $total_pages ?>&sort_by=<?= $sort_by ?>&order=<?= $order ?>&search=<?= urlencode($search) ?>">末頁 »</a></li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">下一頁 →</span></li>
                    <li class="page-item disabled"><span class="page-link">末頁 »</span></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- 跳頁表單 -->
        <div class="d-flex justify-content-center mt-3">
            <form method="get" class="d-flex align-items-center">
                <label class="me-2">跳至第</label>
                <input type="number" name="page" min="1" max="<?= $total_pages ?>" value="<?= $page ?>" class="form-control me-2" style="width:100px;">
                <label class="me-2">頁</label>
                <input type="hidden" name="sort_by" value="<?= $sort_by ?>">
                <input type="hidden" name="order" value="<?= $order ?>">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">跳轉</button>
            </form>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
