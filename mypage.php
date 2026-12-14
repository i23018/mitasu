<?php
// mypage.php : マイページ
// プロフィールの表示と変更、1日の目標値の表示を行う
// 入力ルール：年齢・活動量は必須（選択肢から選ぶ）、アレルギーは任意で100文字以内、
// 身長・体重は任意で、入力した場合は身長50〜250cm・体重10〜300kgの範囲内。
// ルールに合わない入力は保存せず、エラーメッセージを表示する。
require __DIR__ . '/db.php';
$userId = requireLogin();

$pageTitle = 'マイページ';
$msg = '';
$errors = array();

$ageGroups = array('10代', '20代', '30代', '40代', '50代', '60代以上');
$activities = array('低い', 'ふつう', '高い');

// 画面に表示する値（はじめは保存済みプロフィール、エラー時は入力値を保持する）
$profile = getProfile($userId);
$form = array(
    'age_group' => $profile['age_group'],
    'allergy'   => $profile['allergy'],
    'activity'  => $profile['activity'],
    'height'    => $profile['height'],
    'weight'    => $profile['weight'],
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!checkCsrf()) {
        $errors[] = '不正な送信です。もう一度お試しください。';
    }
    $form['age_group'] = isset($_POST['age_group']) ? $_POST['age_group'] : '';
    $form['allergy']   = isset($_POST['allergy']) ? trim($_POST['allergy']) : '';
    $form['activity']  = isset($_POST['activity']) ? $_POST['activity'] : '';
    $form['height']    = isset($_POST['height']) ? trim($_POST['height']) : '';
    $form['weight']    = isset($_POST['weight']) ? trim($_POST['weight']) : '';

    if (!in_array($form['age_group'], $ageGroups, true)) {
        $errors[] = '年齢を選んでください。';
    }
    if (!in_array($form['activity'], $activities, true)) {
        $errors[] = '活動量を選んでください。';
    }
    if (mb_strlen($form['allergy']) > 100) {
        $errors[] = 'アレルギーは100文字以内で入力してください。';
    }
    $height = null;
    if ($form['height'] !== '') {
        if (!is_numeric($form['height']) || (float)$form['height'] < 50 || (float)$form['height'] > 250) {
            $errors[] = '身長は50〜250cmの範囲で入力してください。';
        } else {
            $height = (float)$form['height'];
        }
    }
    $weight = null;
    if ($form['weight'] !== '') {
        if (!is_numeric($form['weight']) || (float)$form['weight'] < 10 || (float)$form['weight'] > 300) {
            $errors[] = '体重は10〜300kgの範囲で入力してください。';
        } else {
            $weight = (float)$form['weight'];
        }
    }

    if (count($errors) === 0) {
        $allergy = ($form['allergy'] === '') ? 'なし' : $form['allergy'];
        $stmt = db()->prepare(
            "REPLACE INTO 11profile (id, age_group, allergy, activity, height, weight)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute(array($userId, $form['age_group'], $allergy, $form['activity'], $height, $weight));
        $msg = 'プロフィールを保存しました。';
        $profile = getProfile($userId);
        $form = array(
            'age_group' => $profile['age_group'],
            'allergy'   => $profile['allergy'],
            'activity'  => $profile['activity'],
            'height'    => $profile['height'],
            'weight'    => $profile['weight'],
        );
    }
}

$tg = targets($profile['activity']);

require __DIR__ . '/header.php';
?>
<h1>マイページ</h1>

<?php if ($msg !== ''): ?>
<div class="msg"><?= h($msg) ?></div>
<?php endif; ?>

<?php if (count($errors) > 0): ?>
<div class="card">
  <p class="error">入力内容に問題があります。保存していません。</p>
  <ul class="error-list">
    <?php foreach ($errors as $e): ?>
    <li><?= h($e) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form method="post" action="mypage.php">
  <?= csrfField() ?>
  <div class="card">
    <label>年齢 <span class="req">必須</span></label>
    <select name="age_group" required>
      <?php foreach ($ageGroups as $g): ?>
      <option value="<?= h($g) ?>" <?= $g === $form['age_group'] ? 'selected' : '' ?>><?= h($g) ?></option>
      <?php endforeach; ?>
    </select>

    <label>アレルギー <span class="opt">任意・100文字以内</span></label>
    <input type="text" name="allergy" maxlength="100" value="<?= h($form['allergy']) ?>">

    <label>活動量 <span class="req">必須</span></label>
    <select name="activity" required>
      <?php foreach ($activities as $a): ?>
      <option value="<?= h($a) ?>" <?= $a === $form['activity'] ? 'selected' : '' ?>><?= h($a) ?></option>
      <?php endforeach; ?>
    </select>

    <label>身長（cm） <span class="opt">任意・50〜250</span></label>
    <input type="number" name="height" step="0.1" min="50" max="250" value="<?= h($form['height']) ?>">

    <label>体重（kg） <span class="opt">任意・10〜300</span></label>
    <input type="number" name="weight" step="0.1" min="10" max="300" value="<?= h($form['weight']) ?>">

    <button type="submit" class="btn">変更を保存する</button>
  </div>
</form>

<div class="card">
  <strong>1日の目標値（目安）</strong>
  <p class="small">エネルギーの目標は活動量「<?= h($profile['activity']) ?>」の場合の値です。</p>
  <table>
    <?php foreach ($NUTRIENTS as $k => $nut): ?>
    <tr>
      <th><?= h($nut[0]) ?></th>
      <td><?= fmtNum($tg[$k]) ?> <?= h($nut[1]) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
