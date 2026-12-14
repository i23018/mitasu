<?php
// logout.php : ログアウト
// セッションを破棄してログイン画面へ送る（POST＋CSRFトークン必須）
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && checkCsrf()) {
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

// 不正な送信の場合は何もせずホームへ戻す
header('Location: index.php');
exit;
