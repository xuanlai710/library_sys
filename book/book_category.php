<?php
include("../connmysql.php");

// 檢查是否有傳入 category_id
if (!isset($_GET['category_id'])) {
    echo "未指定分類";
    exit;
}

$category_id = intval($_GET['category_id']);

// 取得分類名稱
$category_sql = "SELECT category_name FROM Category WHERE category_id = $category_id";
$category_result = $db_link->query($category_sql);
$category_name = ($category_result && $category_result->num_rows > 0) ? $category_result->fetch_assoc()['category_name'] : "未知分類";

// 搜尋書名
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
    JOIN Classify c ON b.book_id = c.book_id
    WHERE c.category_id = $category_id
    $where_keyword
";
$count_result = $db_link->query($count_sql);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// 主查詢
$sql = "
    SELECT b.book_id, b.title, b.publish_date, p.publisher_name, p.publisher_id
    FROM Book b
    JOIN Classify c ON b.book_id = c.book_id
    JOIN Publisher p ON b.publisher_id = p.publisher_id
    WHERE c.category_id = $category_id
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
    <title>分類「<?php echo htmlspecialchars($category_name); ?>」的書籍</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h1 class="text-center mb-3">分類「<?php echo htmlspecialchars($category_name); ?>」的書籍</h1>
    <div class="text-center mb-3">
        <a href="javascript:history.back()" class="btn btn-secondary btn-sm">← 返回上一頁</a>
    </div>

    <!-- 搜尋 -->
    <form method="get" class="d-flex justify-content-center mb-3">
        <input type="hidden" name="category_id" value="<?php echo $category_id; ?>">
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
                    <th>作者</th>
                    <th>出版日期</th>
                    <th>出版社</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): 
                        $book_id = $row['book_id'];
                        $title = $row['title'];
                        $publish_date = $row['publish_date'];
                        $publisher_name = $row['publisher_name'];
                        $publisher_id = $row['publisher_id'];

                        // 查作者
                        $author_sql = "SELECT a.author_name, a.author_id 
                                       FROM Writes w 
                                       JOIN Author a ON w.author_id = a.author_id 
                                       WHERE w.book_id = $book_id";
                        $author_result = $db_link->query($author_sql);
                        $author_links = [];
                        while($a = $author_result->fetch_assoc()) {
                            $author_links[] = "<a href='book_author.php?author_id={$a['author_id']}'>" . htmlspecialchars($a['author_name']) . "</a>";
                        }
                    ?>
                        <tr>
                            <td><?php echo $book_id; ?></td>
                            <td><?php echo htmlspecialchars($title); ?></td>
                            <td><?php echo implode(", ", $author_links); ?></td>
                            <td><?php echo $publish_date; ?></td>
                            <td><a href="book_publisher.php?publisher_id=<?php echo $publisher_id; ?>"><?php echo htmlspecialchars($publisher_name); ?></a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">沒有找到符合的書籍</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 分頁控制 -->
    <nav class="d-flex justify-content-center mt-3">
        <ul class="pagination">
            <li class="page-item <?php if($page <= 1) echo 'disabled'; ?>">
                <a class="page-link" href="?category_id=<?php echo $category_id; ?>&keyword=<?php echo urlencode($keyword); ?>&page=<?php echo $page-1; ?>">上一頁</a>
            </li>

            <?php for($i=1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if($i == $page) echo 'active'; ?>">
                    <a class="page-link" href="?category_id=<?php echo $category_id; ?>&keyword=<?php echo urlencode($keyword); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <li class="page-item <?php if($page >= $total_pages) echo 'disabled'; ?>">
                <a class="page-link" href="?category_id=<?php echo $category_id; ?>&keyword=<?php echo urlencode($keyword); ?>&page=<?php echo $page+1; ?>">下一頁</a>
            </li>
        </ul>
    </nav>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
