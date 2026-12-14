<?php
// 共通ヘッダー。各ページで $pageTitle を設定し、db.php を読み込んでから require する。
// デバイス判定：スマホなら style-sp.css、PC・タブレットなら style-pc.css を読み込む。
$isSp = isSmartphone();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> | ミタス 栄養管理アプリ</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="<?= $isSp ? 'style-sp.css' : 'style-pc.css' ?>">
</head>
<body class="<?= $isSp ? 'device-sp' : 'device-pc' ?>">
<header class="app-header">
  <div class="app-title">ミタス</div>
  <div class="app-subtitle">栄養管理アプリ</div>
</header>
<?php if (currentUserId() !== null): ?>
<div class="user-bar">
  <span><?= h(currentUsername()) ?> さん</span>
  <form method="post" action="logout.php" class="logout-form">
    <?= csrfField() ?>
    <button type="submit" class="btn sub small">ログアウト</button>
  </form>
</div>
<?php endif; ?>
<?php
// 全ページ共通のメニュー。どのページからでも、ホームを経由せずに
// 別のページへ直接遷移できるようにする（下部ナビと併設）。
$navItems = array(
    'index.php'       => array('ホーム', array('index.php')),
    'history.php'     => array('食事履歴', array('history.php', 'meal_edit.php', 'meal_delete.php')),
    'meal_input.php'  => array('食事入力', array('meal_input.php', 'meal_confirm.php', 'meal_complete.php')),
    'recommend.php'   => array('おすすめ食材', array('recommend.php')),
    'mypage.php'      => array('マイページ', array('mypage.php')),
);
// 管理者だけ「管理」メニューを追加する
if (isAdmin()) {
    $navItems['admin.php'] = array('管理', array('admin.php', 'admin_users.php', 'admin_foods.php'));
}
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<?php if (currentUserId() !== null): ?>
<nav class="global-nav">
  <?php foreach ($navItems as $href => $item): ?>
  <a href="<?= h($href) ?>"<?= in_array($currentPage, $item[1], true) ? ' class="on"' : '' ?>><?= h($item[0]) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<main class="container">
