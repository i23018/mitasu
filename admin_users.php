<?php
// admin_users.php : ユーザー管理（管理者専用）
// 登録ユーザーの一覧表示と削除を行う。削除すると、そのユーザーの
// プロフィールと食事記録も一緒に消える（外部キーの ON DELETE CASCADE）。
// 自分自身は削除できない。
require __DIR__ . '/db.php';
$userId = requireAdmin();

$pageTitle = 'ユーザー管理';
$msg = '';
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if (!checkCsrf()) {
        $errors[] = '不正な送信です。もう一度お試しください。';
    } elseif ($targetId === $userId) {
        $errors[] = '自分自身は削除できません。';
    } else {
        $stmt = db()->prepare("SELECT username FROM 11users WHERE id = ?");
        $stmt->execute(array($targetId));
        $target = $stmt->fetch();
        if (!$target) {
            $errors[] = '指定されたユーザーが見つかりません。';
        } else {
            $del = db()->prepare("DELETE FROM 11users WHERE id = ?");
            $del->execute(array($targetId));
            $msg = 'ユーザー「' . $target['username'] . '」を削除しました。';
        }
    }
}

// ユーザー一覧（記録件数つき）
$users = db()->query(
    "SELECT u.id, u.username, u.role, u.created_at, COUNT(m.id) AS meal_count
     FROM 11users u LEFT JOIN 11meals m ON m.user_id = u.id
     GROUP BY u.id, u.username, u.role, u.created_at
     ORDER BY u.id"
)->fetchAll();

require __DIR__ . '/header.php';
?>
<h1>ユーザー管理</h1>

<?php if ($msg !== ''): ?>
<div class="msg"><?= h($msg) ?></div>
<?php endif; ?>

<?php if (count($errors) > 0): ?>
<div class="card">
  <ul class="error-list">
    <?php foreach ($errors as $e): ?>
    <li><?= h($e) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="card">
  <div class="table-wrap">
  <table>
    <tr><th>ユーザー名</th><th>権限</th><th>登録日</th><th>記録件数</th><th>操作</th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><?= h($u['username']) ?><?= (int)$u['id'] === $userId ? '（自分）' : '' ?></td>
      <td><?= $u['role'] === 'admin' ? '管理者' : '一般' ?></td>
      <td><?= h(substr((string)$u['created_at'], 0, 10)) ?></td>
      <td><?= (int)$u['meal_count'] ?> 件</td>
      <td>
        <?php if ((int)$u['id'] !== $userId): ?>
        <form method="post" action="admin_users.php" class="inline-form"
              onsubmit="return confirm(<?= h(json_encode('ユーザー「' . $u['username'] . '」と、その記録をすべて削除しますか？', JSON_UNESCAPED_UNICODE)) ?>);">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button type="submit" class="btn small danger">削除</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
</div>

<p><a class="btn sub" href="admin.php">管理ページに戻る</a></p>

<?php require __DIR__ . '/footer.php'; ?>
