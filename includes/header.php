<?php
// 共用頁首：HTML <head> 與（可選的）導覽列
// 使用前設定：
//   $page_title  頁面標題（必填）
//   $active_nav  目前所在的導覽項目：'book'、'author'、'publisher'、'category'
//                不設定則不顯示導覽列（例如新增／修改頁、書籍明細頁）
$active_nav = isset($active_nav) ? $active_nav : null;

$nav_items = [
    'book'      => ['index.php',          '書籍清單'],
    'author'    => ['author_list.php',    '作者列表'],
    'publisher' => ['publisher_list.php', '出版社列表'],
    'category'  => ['category_list.php',  '分類列表'],
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($page_title) ?></title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<!-- d-flex flex-column min-vh-100：讓頁尾在內容較少時也貼齊視窗底部 -->
<body class="bg-light d-flex flex-column min-vh-100">
<?php if ($active_nav !== null): ?>

<!-- 導覽列（sticky-top：往下捲動時固定在畫面上方） -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">圖書管理系統</a>
        <div>
            <ul class="navbar-nav">
                <?php foreach ($nav_items as $key => $item): ?>
                    <li class="nav-item"><a class="nav-link<?= $key === $active_nav ? ' active' : '' ?>" href="<?= $item[0] ?>"><?= $item[1] ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <?php if (isset($_SESSION['admin_id'])): ?>
                <a class="btn btn-outline-light btn-sm" href="add/add_book.php">新增書籍</a>
                <a class="btn btn-outline-light btn-sm" href="add/add_author.php">新增作者</a>
                <a class="btn btn-outline-light btn-sm" href="add/add_publisher.php">新增出版社</a>
                <a class="btn btn-outline-light btn-sm" href="add/add_category.php">新增分類</a>
                <a class="btn btn-outline-warning btn-sm" href="change_password.php">修改密碼</a>
                <a class="btn btn-danger btn-sm" href="admin_logout.php">登出</a>
            <?php else: ?>
                <a class="btn btn-warning btn-sm" href="admin_login.php">管理員登入</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<?php endif; ?>
