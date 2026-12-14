<?php
// admin.php : 管理ページ（管理者専用）
// 全体の統計を表示し、ユーザー管理・食品データベース管理への入口になる
require __DIR__ . '/db.php';
$userId = requireAdmin();

$pageTitle = '管理';

// 統計：ユーザー数・記録総数・今日の記録数・食品数
$userCount = (int)db()->query("SELECT COUNT(*) FROM 11users")->fetchColumn();
$mealCount = (int)db()->query("SELECT COUNT(*) FROM 11meals")->fetchColumn();
$stmt = db()->prepare("SELECT COUNT(*) FROM 11meals WHERE meal_date = ?");
$stmt->execute(array(date('Y-m-d')));
$todayCount = (int)$stmt->fetchColumn();
$foodCount = (int)db()->query("SELECT COUNT(*) FROM 11foods")->fetchColumn();

require __DIR__ . '/header.php';
?>
<h1>管理ページ</h1>
<p class="small">管理者だけが利用できるページです。</p>

<div class="card">
  <strong>全体の統計</strong>
  <table>
    <tr><th>登録ユーザー数</th><td><?= $userCount ?> 人</td></tr>
    <tr><th>食事記録の総数</th><td><?= $mealCount ?> 件</td></tr>
    <tr><th>今日の記録数</th><td><?= $todayCount ?> 件</td></tr>
    <tr><th>食品データベース</th><td><?= $foodCount ?> 品目</td></tr>
  </table>
</div>

<div class="card">
  <strong>管理メニュー</strong>
  <p><a class="btn" href="admin_users.php">ユーザー管理</a></p>
  <p><a class="btn" href="admin_foods.php">食品データベース管理</a></p>
</div>

<?php require __DIR__ . '/footer.php'; ?>
