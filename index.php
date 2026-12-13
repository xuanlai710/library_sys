<!--使用者登入後會顯示所有書籍，資料庫中書名、書籍作者、出版日、出版社、標籤是Author、Publisher、Category中的id，因此顯示時要先連結這三個table，
再根據id查出name作顯示

Book (book_id, title, publish_date, publisher_id)

Author (author_id, author_name, sex, birthdate, mail, publisher_id)

Publisher (publisher_id, publisher_name, tel, mail, addr)

Writes (author_id, book_id)  M:N 關聯表

Category (category_id, category_name) 

Classify (book_id, category_id)  書籍與分類的 M:N 關聯表-->
<?php
    session_start();
    include("connmysql.php");
    include("csrf.php");

    // 取得排序依據與方式（預設用 book_id 升冪）
    $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'book_id';
    $order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

    // 安全篩選避免 SQL Injection
    $allowed_sort = ['book_id', 'title', 'publish_date'];
    $allowed_order = ['ASC', 'DESC'];
    if (!in_array($sort_by, $allowed_sort)) $sort_by = 'book_id';
    if (!in_array($order, $allowed_order)) $order = 'ASC';

    //查詢所用
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    $search_condition = '';
    if ($keyword !== '') {
        $safe_keyword = $db_link->real_escape_string($keyword);
        $search_condition = "WHERE b.title LIKE '%$safe_keyword%'";
    }

    // 分頁設定
    $records_per_page = 10; // 每頁顯示筆數
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    $start_from = ($page - 1) * $records_per_page;

    $sql_query = 
    "SELECT 
        b.book_id,
        b.title,
        b.publish_date,
        p.publisher_name,
        b.publisher_id
    FROM Book b
    JOIN Publisher p ON b.publisher_id = p.publisher_id
    $search_condition
    ORDER BY $sort_by $order
    LIMIT $start_from, $records_per_page";

    $result = $db_link->query($sql_query);
    $total_query = "SELECT COUNT(*) AS total FROM Book b $search_condition";
    $total_result = $db_link->query($total_query);
    $total_row = $total_result->fetch_assoc();
    $total_records = $total_row['total'];
    $total_pages = ceil($total_records / $records_per_page);

?>

<html>
<head>
    <meta charset="UTF-8">
    <title>圖書管理系統</title>
    <!-- Bootstrap 5 CDN -->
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
        <h1 class="text-center mb-4">書籍清單</h1>

        <!-- 搜尋 -->
        <form method="get" class="row g-2 mb-3 justify-content-center">
            <div class="col-auto">
                <input type="text" name="keyword" class="form-control" placeholder="輸入書名搜尋"
                    value="<?php echo isset($_GET['keyword']) ? htmlspecialchars($_GET['keyword']) : ''; ?>">
            </div>
            <input type="hidden" name="sort_by" value="<?php echo $sort_by; ?>">
            <input type="hidden" name="order" value="<?php echo $order; ?>">
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">搜尋</button>
            </div>
        </form>

        <p class="text-center text-muted">目前資料筆數：<?php echo $total_records; ?></p>

        <!-- 排序 -->
        <form method="get" class="row g-2 mb-4 justify-content-center">
            <div class="col-auto">
                <select name="sort_by" class="form-select">
                    <option value="book_id" <?php if ($sort_by == 'book_id') echo 'selected'; ?>>編號</option>
                    <option value="title" <?php if ($sort_by == 'title') echo 'selected'; ?>>書名</option>
                    <option value="publish_date" <?php if ($sort_by == 'publish_date') echo 'selected'; ?>>出版日期</option>
                </select>
            </div>
            <div class="col-auto">
                <select name="order" class="form-select">
                    <option value="ASC" <?php if ($order == 'ASC') echo 'selected'; ?>>升冪(A~Z)</option>
                    <option value="DESC" <?php if ($order == 'DESC') echo 'selected'; ?>>降冪(Z~A)</option>
                </select>
            </div>
            <input type="hidden" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>">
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
                        <th>書名</th>
                        <th>作者</th>
                        <th>出版日期</th>
                        <th>出版社</th>
                        <th>分類</th>
                        <?php if (isset($_SESSION['admin_id'])) echo "<th>操作</th>"; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                        $book_id = $row["book_id"];
                        $title = $row["title"];
                        $publish_date = $row["publish_date"];
                        $publisher_name = $row["publisher_name"];
                        $publisher_id = $row["publisher_id"];

                        // 查詢作者
                        $author_sql = "SELECT a.author_id, a.author_name FROM Writes w 
                                        JOIN Author a ON w.author_id = a.author_id 
                                        WHERE w.book_id = $book_id";
                        $author_result = $db_link->query($author_sql);
                        $author_links = [];
                        while ($author_row = $author_result->fetch_assoc()) {
                            $aid = $author_row["author_id"];
                            $aname = htmlspecialchars($author_row["author_name"]);
                            $author_links[] = "<a href='book/book_author.php?author_id=$aid'>$aname</a>";
                        }
                        $author_list = implode("<br>", $author_links);

                        // 查詢分類
                        $category_sql = "
                            SELECT c.category_id, c.category_name 
                            FROM Classify cl 
                            JOIN Category c ON cl.category_id = c.category_id 
                            WHERE cl.book_id = $book_id";
                        $category_result = $db_link->query($category_sql);
                        $category_links = [];
                        while ($category_row = $category_result->fetch_assoc()) {
                            $cid = $category_row["category_id"];
                            $cname = htmlspecialchars($category_row["category_name"]);
                            $category_links[] = "<a href='book/book_category.php?category_id=$cid'>$cname</a>";
                        }
                        $category_list = implode(", ", $category_links);
                    ?>
                    <tr>
                        <td><?php echo $book_id; ?></td>
                        <td><?php echo htmlspecialchars($title); ?></td>
                        <td><?php echo $author_list; ?></td>
                        <td><?php echo $publish_date; ?></td>
                        <td><a href='book/book_publisher.php?publisher_id=<?php echo $publisher_id; ?>'><?php echo htmlspecialchars($publisher_name); ?></a></td>
                        <td><?php echo $category_list; ?></td>
                        <?php if (isset($_SESSION['admin_id'])): ?>
                        <td>
                            <a href="add/add_book.php?book_id=<?php echo $book_id; ?>" class="btn btn-sm btn-warning">修改</a>
                            <form method="post" action="add/delete_book.php" class="d-inline" onsubmit="return confirm('確定要刪除這本書嗎？')">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="book_id" value="<?php echo $book_id; ?>">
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
                <!-- 首頁 -->
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=1&sort_by=<?php echo $sort_by; ?>&order=<?php echo $order; ?>&keyword=<?php echo urlencode($keyword); ?>">« 首頁</a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">« 首頁</span></li>
                <?php endif; ?>

                <!-- 上一頁 -->
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo ($page-1); ?>&sort_by=<?php echo $sort_by; ?>&order=<?php echo $order; ?>&keyword=<?php echo urlencode($keyword); ?>">← 上一頁</a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">← 上一頁</span></li>
                <?php endif; ?>

                <!-- 當前頁資訊 -->
                <li class="page-item disabled">
                    <span class="page-link">第 <?php echo $page; ?> 頁 / 共 <?php echo $total_pages; ?> 頁</span>
                </li>

                <!-- 下一頁 -->
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo ($page+1); ?>&sort_by=<?php echo $sort_by; ?>&order=<?php echo $order; ?>&keyword=<?php echo urlencode($keyword); ?>">下一頁 →</a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">下一頁 →</span></li>
                <?php endif; ?>

                <!-- 末頁 -->
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $total_pages; ?>&sort_by=<?php echo $sort_by; ?>&order=<?php echo $order; ?>&keyword=<?php echo urlencode($keyword); ?>">末頁 »</a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled"><span class="page-link">末頁 »</span></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- 頁碼跳轉 -->
        <div class="d-flex justify-content-center mt-3">
            <form method="get" class="d-flex align-items-center">
                <label class="me-2">跳至第</label>
                <input type="number" name="page" min="1" max="<?php echo $total_pages; ?>" value="<?php echo $page; ?>" class="form-control me-2" style="width:100px;">
                <label class="me-2">頁</label>
                <input type="hidden" name="sort_by" value="<?php echo $sort_by; ?>">
                <input type="hidden" name="order" value="<?php echo $order; ?>">
                <input type="hidden" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>">
                <button type="submit" class="btn btn-primary">跳轉</button>
            </form>
        </div>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
