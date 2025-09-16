<?php
include("../connmysql.php");

$author_id = intval($_GET['author_id']);

// 查詢作者名稱
$author_name_sql = "SELECT author_name FROM Author WHERE author_id = $author_id";
$name_result = $db_link->query($author_name_sql);
$author_name = $name_result->fetch_assoc()['author_name'];

// 搜尋關鍵字
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$where_keyword = $keyword ? " AND b.title LIKE '%" . $db_link->real_escape_string($keyword) . "%'" : '';

// 分頁參數
$records_per_page = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$start_from = ($page - 1) * $records_per_page;

// 查總筆數
$count_sql = "
    SELECT COUNT(*) AS total
    FROM Book b
    JOIN Writes w ON b.book_id = w.book_id
    WHERE w.author_id = $author_id
    $where_keyword
";
$count_result = $db_link->query($count_sql);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// 主查詢
$sql = "
    SELECT b.book_id, b.title, b.publish_date, p.publisher_name, p.publisher_id
    FROM Book b
    JOIN Writes w ON b.book_id = w.book_id
    JOIN Publisher p ON b.publisher_id = p.publisher_id
    WHERE w.author_id = $author_id
    $where_keyword
    ORDER BY b.book_id ASC
    LIMIT $start_from, $records_per_page
";
$result = $db_link->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($author_name); ?> 的著作</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h1 class="text-center mb-3"><?php echo htmlspecialchars($author_name); ?> 的著作</h1>
    <div class="text-center mb-3">
        <a href="javascript:history.back()" class="btn btn-secondary btn-sm">← 返回上一頁</a>
    </div>

    <!-- 搜尋表單 -->
    <form method="get" class="d-flex justify-content-center mb-3">
        <input type="hidden" name="author_id" value="<?php echo $author_id; ?>">
        <input type="text" name="keyword" class="form-control w-25 me-2" placeholder="搜尋書名" value="<?php echo htmlspecialchars($keyword); ?>">
        <button type="submit" class="btn btn-primary">搜尋</button>
    </form>

    <!-- 書籍表格 -->
    <div class="table-responsive">
        <table class="table table-striped table-hover text-center align-middle">
            <thead class="table-dark">
                <tr>
                    <th>編號</th>
                    <th>書名</th>
                    <th>出版日期</th>
                    <th>出版社</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['book_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo $row['publish_date']; ?></td>
                            <td><a href="book_publisher.php?publisher_id=<?php echo $row['publisher_id']; ?>"><?php echo htmlspecialchars($row['publisher_name']); ?></a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4">沒有找到符合的書籍</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 分頁控制 -->
    <nav class="d-flex justify-content-center mt-3">
        <ul class="pagination">
            <li class="page-item <?php if($page <= 1) echo 'disabled'; ?>">
                <a class="page-link" href="?author_id=<?php echo $author_id; ?>&keyword=<?php echo urlencode($keyword); ?>&page=<?php echo $page-1; ?>">上一頁</a>
            </li>

            <?php for($i=1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if($i == $page) echo 'active'; ?>">
                    <a class="page-link" href="?author_id=<?php echo $author_id; ?>&keyword=<?php echo urlencode($keyword); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <li class="page-item <?php if($page >= $total_pages) echo 'disabled'; ?>">
                <a class="page-link" href="?author_id=<?php echo $author_id; ?>&keyword=<?php echo urlencode($keyword); ?>&page=<?php echo $page+1; ?>">下一頁</a>
            </li>
        </ul>
    </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
