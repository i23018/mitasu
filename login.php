<?php
// login.php : ログイン
// ユーザー名とパスワードで認証し、成功したらホームへ送る。
// 失敗時は、どちらが違うか分からない形でエラーを表示する。
require __DIR__ . '/db.php';

$pageTitle = 'ログイン';
$errors = array();
$username = '';

// ログイン済みならホームへ
if (currentUserId() !== null) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

    if (!checkCsrf()) {
        $errors[] = '不正な送信です。もう一度お試しください。';
    } elseif ($username === '' || $password === '') {
        $errors[] = 'ユーザー名とパスワードを入力してください。';
    } else {
        $stmt = db()->prepare("SELECT * FROM 11users WHERE username = ?");
        $stmt->execute(array($username));
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            loginAs($user['id'], $user['username'], isset($user['role']) ? $user['role'] : 'user');
            header('Location: index.php');
            exit;
        }
        $errors[] = 'ユーザー名またはパスワードが違います。';
    }
}

require __DIR__ . '/header.php';
?>
<h1>ログイン</h1>

<?php if (count($errors) > 0): ?>
<div class="card">
  <ul class="error-list">
    <?php foreach ($errors as $e): ?>
    <li><?= h($e) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form method="post" action="login.php">
  <?= csrfField() ?>
  <div class="card">
    <label>ユーザー名 <span class="req">必須</span></label>
    <input type="text" name="username" maxlength="20" required
           autocomplete="username" value="<?= h($username) ?>">

    <label>パスワード <span class="req">必須</span></label>
    <input type="password" name="password" required autocomplete="current-password">

    <button type="submit" class="btn">ログインする</button>
  </div>
</form>

<div class="card">
  <p>はじめての方は <a href="register.php">ユーザー登録</a> からどうぞ。</p>
  <p class="small">デモアカウント：ユーザー名 demo／パスワード demo1234<br>
  管理者アカウント：ユーザー名 admin／パスワード admin1234</p>
</div>

<?php require __DIR__ . '/footer.php'; ?>
