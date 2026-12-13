<?php
// 共用分頁列：首頁／上一頁／第 N 頁／下一頁／末頁，以及「跳至第 N 頁」表單
//   $page         目前頁數
//   $total_pages  總頁數
//   $params       換頁時要保留的查詢參數，例如 ['sort_by' => ..., 'order' => ..., 'keyword' => ...]
function render_pagination($page, $total_pages, $params) {
    $url = function ($p) use ($params) {
        return '?' . htmlspecialchars(http_build_query(['page' => $p] + $params));
    };
    $link = function ($p, $label, $enabled) use ($url) {
        if ($enabled) {
            return '<li class="page-item"><a class="page-link" href="' . $url($p) . '">' . $label . '</a></li>' . "\n";
        }
        return '<li class="page-item disabled"><span class="page-link">' . $label . '</span></li>' . "\n";
    };
    ?>
    <!-- 分頁 -->
    <nav>
        <ul class="pagination justify-content-center">
            <?= $link(1, '« 首頁', $page > 1) ?>
            <?= $link($page - 1, '← 上一頁', $page > 1) ?>
            <li class="page-item disabled"><span class="page-link">第 <?= $page ?> 頁 / 共 <?= $total_pages ?> 頁</span></li>
            <?= $link($page + 1, '下一頁 →', $page < $total_pages) ?>
            <?= $link($total_pages, '末頁 »', $page < $total_pages) ?>
        </ul>
    </nav>

    <!-- 頁碼跳轉 -->
    <div class="d-flex justify-content-center mt-3">
        <form method="get" class="d-flex align-items-center">
            <label class="me-2">跳至第</label>
            <input type="number" name="page" min="1" max="<?= $total_pages ?>" value="<?= $page ?>" class="form-control me-2" style="width:100px;">
            <label class="me-2">頁</label>
            <?php foreach ($params as $name => $value): ?>
                <input type="hidden" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>">
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary">跳轉</button>
        </form>
    </div>
    <?php
}
