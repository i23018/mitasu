<?php
// register.php : ユーザー登録
// 入力ルール：ユーザー名は3〜20文字（半角英数字とアンダースコア）、
// パスワードは8文字以上で確認用と一致すること。ユーザー名は重複不可。
// パスワードはハッシュ化して保存し、登録後はそのままログイン状態にする。
require __DIR__ . '/db.php';

$pageTitle = 'ユーザー登録';
$errors = array();
$username = '';

if (currentUserId() !== null) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $password2 = isset($_POST['password2']) ? (string)$_POST['password2'] : '';

    if (!checkCsrf()) {
        $errors[] = '不正な送信です。もう一度お試しください。';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        $errors[] = 'ユーザー名は3〜20文字の半角英数字とアンダースコアで入力してください。';
    }
    if (strlen($password) < 8) {
        $errors[] = 'パスワードは8文字以上で入力してください。';
    }
    if ($password !== $password2) {
        $errors[] = '確認用パスワードが一致しません。';
    }

    if (count($errors) === 0) {
        $stmt = db()->prepare("SELECT id FROM 11users WHERE username = ?");
        $stmt->execute(array($username));
        if ($stmt->fetch()) {
            $errors[] = 'そのユーザー名は既に使われています。';
        }
    }

    if (count($errors) === 0) {
        $pdo = db();
        $pdo->beginTransaction();
        $ins = $pdo->prepare(
            "INSERT INTO 11users (username, password_hash) VALUES (?, ?)"
        );
        $ins->execute(array($username, password_hash($password, PASSWORD_DEFAULT)));
        $userId = (int)$pdo->lastInsertId();
        // プロフィールの初期値（id はユーザーIDと共通）
        $prof = $pdo->prepare(
            "INSERT INTO 11profile (id, age_group, allergy, activity, height, weight)
             VALUES (?, '20代', 'なし', 'ふつう', NULL, NULL)"
        );
        $prof->execute(array($userId));
        $pdo->commit();
        loginAs($userId, $username);
        header('Location: index.php');
        exit;
    }
}

require __DIR__ . '/header.php';
?>
<h1>ユーザー登録</h1>

<?php if (count($errors) > 0): ?>
<div class="card">
  <p class="error">入力内容に問題があります。登録していません。</p>
  <ul class="error-list">
    <?php foreach ($errors as $e): ?>
    <li><?= h($e) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form method="post" action="register.php">
  <?= csrfField() ?>
  <div class="card">
    <label>ユーザー名 <span class="req">必須</span>
      <span class="opt">3〜20文字・半角英数字とアンダースコア</span></label>
    <input type="text" name="username" maxlength="20" required
           autocomplete="username" value="<?= h($username) ?>">

    <label>パスワード <span class="req">必須</span>
      <span class="opt">8文字以上</span></label>
    <input type="password" name="password" required autocomplete="new-password">

    <label>パスワード（確認） <span class="req">必須</span></label>
    <input type="password" name="password2" required autocomplete="new-password">

    <button type="submit" class="btn">登録する</button>
  </div>
</form>

<div class="card">
  <p>登録済みの方は <a href="login.php">ログイン</a> からどうぞ。</p>
</div>

<?php require __DIR__ . '/footer.php'; ?>
