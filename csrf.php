<?php
// CSRF 防護：每個 session 產生一組隨機 token，
// 會修改資料的表單都要帶上這組 token，伺服器端比對一致才處理。

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 取得目前 session 的 token（沒有就產生一組）
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// 輸出放在表單裡的隱藏欄位
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// 驗證請求：必須是 POST 且 token 正確，否則中止
function csrf_verify() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('錯誤：此操作只接受表單送出（POST）。');
    }
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('請求驗證失敗（CSRF token 無效），請重新整理頁面後再試一次。');
    }
}
?>
