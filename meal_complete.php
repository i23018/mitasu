<?php
// meal_complete.php : 食事入力（完了ステップ）
// 確認画面から送られた内容をデータベースへ登録し、完了を表示する
// 登録後はGETへリダイレクトする（再読み込みでの二重登録を防ぐため）
require __DIR__ . '/db.php';
$userId = requireLogin();

$pageTitle = '登録完了';
$done = false;
$errors = array();
$date = '';
$mealType = '';
$count = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['items_json'])) {
    $date = isset($_POST['date']) ? $_POST['date'] : '';
    $mealType = isset($_POST['meal_type']) ? $_POST['meal_type'] : '';
    $decoded = json_decode($_POST['items_json'], true);
    $items = is_array($decoded) ? $decoded : array();

    // 入力チェック（確認画面を通らずに送られた場合もここで弾く）
    $errors = validateMealInput($date, $mealType, $items);
    if (!checkCsrf()) {
        array_unshift($errors, '不正な送信です。もう一度お試しください。');
    }
    if (count($errors) === 0) {
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO 11meals (user_id, meal_date, meal_type) VALUES (?, ?, ?)");
        $stmt->execute(array($userId, $date, $mealType));
        $mealId = (int)$pdo->lastInsertId();
        insertMealItems($mealId, $items);
        $pdo->commit();
        // 完了表示はGETで行う（PRGパターン）
        header('Location: meal_complete.php?done=1'
            . '&date=' . urlencode($date)
            . '&meal_type=' . urlencode($mealType)
            . '&count=' . count($items));
        exit;
    }
} elseif (isset($_GET['done'])) {
    $done = true;
    $date = isset($_GET['date']) ? $_GET['date'] : '';
    $mealType = isset($_GET['meal_type']) ? $_GET['meal_type'] : '';
    $count = isset($_GET['count']) ? (int)$_GET['count'] : 0;
}

require __DIR__ . '/header.php';
?>
<h1>登録完了</h1>

<?php if ($done): ?>
<div class="card">
  <p>次の内容で登録しました。</p>
  <table>
    <tr><th>日付</th><td><?= h($date) ?></td></tr>
    <tr><th>食事</th><td><?= h($mealType) ?></td></tr>
    <tr><th>品数</th><td><?= $count ?> 品</td></tr>
  </table>
</div>
<p>
  <a class="btn" href="index.php">ホームへ戻る</a>
  <a class="btn sub" href="history.php?date=<?= h($date) ?>">食事履歴を見る</a>
</p>
<?php elseif (count($errors) > 0): ?>
<div class="card">
  <p class="error">入力内容に問題があるため、登録できませんでした。</p>
  <ul class="error-list">
    <?php foreach ($errors as $e): ?>
    <li><?= h($e) ?></li>
    <?php endforeach; ?>
  </ul>
  <p><a href="meal_input.php">食事入力に戻る</a></p>
</div>
<?php else: ?>
<div class="card">登録できる内容がありませんでした。<a href="meal_input.php">食事入力に戻る</a></div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
