<?php
// admin_foods.php : 食品データベース管理（管理者専用）
// 食品の追加・変更・削除を行う。食事記録の明細は登録時点の栄養素を
// コピーして持つため、食品を変更・削除しても過去の記録は変わらない。
// 入力ルール：食品名は必須で50文字以内、単位は任意で20文字以内、
// 栄養素10種類は0以上の数値、摂りやすさは3段階、理由は任意で50文字以内。
require __DIR__ . '/db.php';
$userId = requireAdmin();

$pageTitle = '食品データベース管理';
$msg = '';
$errors = array();
$nutrientKeys = array_keys($NUTRIENTS);

// フォームの初期値（新規追加用）
$form = array('id' => '', 'name' => '', 'unit' => '', 'ease' => 2, 'ease_note' => '');
foreach ($nutrientKeys as $k) { $form[$k] = '0'; }

// 変更対象の読み込み（?id= 指定時）
if (isset($_GET['id'])) {
    $stmt = db()->prepare("SELECT * FROM 11foods WHERE id = ?");
    $stmt->execute(array((int)$_GET['id']));
    $food = $stmt->fetch();
    if ($food) {
        $form = $food;
    } else {
        $errors[] = '指定された食品が見つかりません。';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if (!checkCsrf()) {
        $errors[] = '不正な送信です。もう一度お試しください。';
    } elseif ($action === 'delete') {
        $delId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $stmt = db()->prepare("SELECT name FROM 11foods WHERE id = ?");
        $stmt->execute(array($delId));
        $target = $stmt->fetch();
        if (!$target) {
            $errors[] = '指定された食品が見つかりません。';
        } else {
            $del = db()->prepare("DELETE FROM 11foods WHERE id = ?");
            $del->execute(array($delId));
            $msg = '食品「' . $target['name'] . '」を削除しました。';
        }
    } elseif ($action === 'save') {
        // 入力値をフォームに保持する
        $form['id'] = isset($_POST['id']) ? $_POST['id'] : '';
        $form['name'] = isset($_POST['name']) ? trim($_POST['name']) : '';
        $form['unit'] = isset($_POST['unit']) ? trim($_POST['unit']) : '';
        $form['ease'] = isset($_POST['ease']) ? (int)$_POST['ease'] : 2;
        $form['ease_note'] = isset($_POST['ease_note']) ? trim($_POST['ease_note']) : '';
        foreach ($nutrientKeys as $k) {
            $form[$k] = isset($_POST[$k]) ? trim($_POST[$k]) : '';
        }

        if ($form['name'] === '') {
            $errors[] = '食品名を入力してください。';
        } elseif (mb_strlen($form['name']) > 50) {
            $errors[] = '食品名は50文字以内で入力してください。';
        }
        if (mb_strlen($form['unit']) > 20) {
            $errors[] = '単位は20文字以内で入力してください。';
        }
        foreach ($nutrientKeys as $k) {
            $v = $form[$k];
            if ($v === '' || !is_numeric($v) || (float)$v < 0 || (float)$v > 100000) {
                $errors[] = $NUTRIENTS[$k][0] . 'は0以上の数値で入力してください。';
            }
        }
        if (!in_array($form['ease'], array(1, 2, 3), true)) {
            $errors[] = '摂りやすさを選んでください。';
        }
        if (mb_strlen($form['ease_note']) > 50) {
            $errors[] = '摂りやすさの理由は50文字以内で入力してください。';
        }

        if (count($errors) === 0) {
            $params = array($form['name'], $form['unit']);
            foreach ($nutrientKeys as $k) { $params[] = (float)$form[$k]; }
            $params[] = $form['ease'];
            $params[] = $form['ease_note'];

            if ($form['id'] !== '' && (int)$form['id'] > 0) {
                $sets = array('name = ?', 'unit = ?');
                foreach ($nutrientKeys as $k) { $sets[] = "{$k} = ?"; }
                $sets[] = 'ease = ?';
                $sets[] = 'ease_note = ?';
                $params[] = (int)$form['id'];
                $upd = db()->prepare(
                    "UPDATE 11foods SET " . implode(', ', $sets) . " WHERE id = ?"
                );
                $upd->execute($params);
                $msg = '食品「' . $form['name'] . '」を変更しました。';
            } else {
                $cols = array_merge(array('name', 'unit'), $nutrientKeys, array('ease', 'ease_note'));
                $marks = implode(', ', array_fill(0, count($cols), '?'));
                $ins = db()->prepare(
                    "INSERT INTO 11foods (" . implode(', ', $cols) . ") VALUES ({$marks})"
                );
                $ins->execute($params);
                $msg = '食品「' . $form['name'] . '」を追加しました。';
            }
            // 保存後は新規追加の初期値に戻す
            $form = array('id' => '', 'name' => '', 'unit' => '', 'ease' => 2, 'ease_note' => '');
            foreach ($nutrientKeys as $k) { $form[$k] = '0'; }
        }
    }
}

$foods = db()->query("SELECT * FROM 11foods ORDER BY id")->fetchAll();
$easeLabels = array(3 => '◎ 摂りやすい', 2 => '○ ふつう', 1 => '△ 少し手間');

require __DIR__ . '/header.php';
?>
<h1>食品データベース管理</h1>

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

<form method="post" action="admin_foods.php">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= h($form['id']) ?>">
  <div class="card">
    <strong><?= $form['id'] !== '' ? '食品の変更' : '食品の追加' ?></strong>

    <label>食品名 <span class="req">必須</span> <span class="opt">50文字以内</span></label>
    <input type="text" name="name" maxlength="50" required value="<?= h($form['name']) ?>">

    <label>単位（1食分の目安） <span class="opt">任意・20文字以内</span></label>
    <input type="text" name="unit" maxlength="20" value="<?= h($form['unit']) ?>">

    <?php foreach ($NUTRIENTS as $k => $nut): ?>
    <label><?= h($nut[0]) ?>（<?= h($nut[1]) ?>） <span class="req">必須</span>
      <span class="opt">1食分あたり・0以上</span></label>
    <input type="number" name="<?= h($k) ?>" step="0.1" min="0" required
           value="<?= h($form[$k]) ?>">
    <?php endforeach; ?>

    <label>摂りやすさ <span class="req">必須</span></label>
    <select name="ease" required>
      <?php foreach ($easeLabels as $v => $label): ?>
      <option value="<?= $v ?>" <?= (int)$form['ease'] === $v ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>

    <label>摂りやすさの理由 <span class="opt">任意・50文字以内</span></label>
    <input type="text" name="ease_note" maxlength="50" value="<?= h($form['ease_note']) ?>">

    <button type="submit" class="btn"><?= $form['id'] !== '' ? '変更を保存する' : '追加する' ?></button>
    <?php if ($form['id'] !== ''): ?>
    <a class="btn sub" href="admin_foods.php">追加に戻る</a>
    <?php endif; ?>
  </div>
</form>

<div class="card">
  <strong>登録済みの食品（<?= count($foods) ?>品目）</strong>
  <div class="table-wrap">
  <table>
    <tr><th>食品名</th><th>単位</th><th>エネルギー</th><th>操作</th></tr>
    <?php foreach ($foods as $f): ?>
    <tr>
      <td><?= h($f['name']) ?></td>
      <td><?= h($f['unit']) ?></td>
      <td><?= fmtNum($f['energy']) ?> kcal</td>
      <td>
        <a class="btn sub small" href="admin_foods.php?id=<?= (int)$f['id'] ?>">変更</a>
        <form method="post" action="admin_foods.php" class="inline-form"
              onsubmit="return confirm(<?= h(json_encode('食品「' . $f['name'] . '」を削除しますか？（過去の食事記録は変わりません）', JSON_UNESCAPED_UNICODE)) ?>);">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <button type="submit" class="btn small danger">削除</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
</div>

<p><a class="btn sub" href="admin.php">管理ページに戻る</a></p>

<?php require __DIR__ . '/footer.php'; ?>
