<?php
// recommend.php : おすすめ食材
// 今日の達成率が最も低い栄養素を自動判定し、それを多く含む食材を一覧で提案する
// 栄養素のボタンを押せば、自分で選んだ栄養素のおすすめも見られる
// 表示はすっきりさせるため、順位・含有量・摂りやすさなどのラベルは出さず
// 食材名のリストだけにする（並び順は含有量の多い順）
require __DIR__ . '/db.php';
$userId = requireLogin();

$pageTitle = 'おすすめ食材';
$today = date('Y-m-d');
$profile = getProfile($userId);
$tg = targets($profile['activity']);
$totals = dayTotals($today, $userId);
$rates = achievementRates($totals, $tg);

// 栄養素の指定があればそれを使い、なければ達成率が最も低い栄養素を自動判定する
$auto = true;
$key = isset($_GET['n']) ? $_GET['n'] : '';
if ($key !== '' && array_key_exists($key, $NUTRIENTS)) {
    $auto = false;
} else {
    $key = null;
    foreach ($rates as $k => $r) {
        if ($key === null || $r < $rates[$key]) { $key = $k; }
    }
}

// その栄養素を含む食材を、含有量の多い順に全件取得する
// （$key は $NUTRIENTS のキーであることを確認済みなので、列名として使ってよい）
// はじめは上位5件だけを表示し、「その他の食材も見る」で全件に切り替える
$stmt = db()->query(
    "SELECT * FROM 11foods WHERE {$key} > 0 ORDER BY {$key} DESC"
);
$allFoods = $stmt->fetchAll();
$showAll = isset($_GET['all']);
$foods = $showAll ? $allFoods : array_slice($allFoods, 0, 5);

require __DIR__ . '/header.php';
?>
<h1>おすすめ食材</h1>

<div class="chips">
  <?php foreach ($NUTRIENTS as $k => $nut): ?>
  <a class="chip <?= $k === $key ? 'on' : '' ?>" href="recommend.php?n=<?= h($k) ?>"><?= h($nut[0]) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <?php if ($auto && $rates[$key] < 100): ?>
  <p>今日は<strong><?= h($NUTRIENTS[$key][0]) ?></strong>が不足気味です（達成率 <?= $rates[$key] ?>％）。
  <?= h($NUTRIENTS[$key][0]) ?>を多く含む食材はこちらです。</p>
  <?php elseif ($auto): ?>
  <p>今日はすべての栄養素が目標に達しています。参考に、
  <strong><?= h($NUTRIENTS[$key][0]) ?></strong>を多く含む食材です。</p>
  <?php else: ?>
  <p><strong><?= h($NUTRIENTS[$key][0]) ?></strong>を多く含む食材です
  （今日の達成率 <?= $rates[$key] ?>％）。</p>
  <?php endif; ?>

  <?php if (count($foods) > 0): ?>
  <ul class="food-list">
    <?php foreach ($foods as $f): ?>
    <li><?= h($f['name']) ?> <span class="small">（<?= h($f['unit']) ?>）</span></li>
    <?php endforeach; ?>
  </ul>
  <?php if (!$showAll && count($allFoods) > 5): ?>
  <p style="margin-top:12px"><a class="btn sub" href="recommend.php?n=<?= h($key) ?>&all=1">その他の食材も見る（全<?= count($allFoods) ?>件）</a></p>
  <?php elseif ($showAll && count($allFoods) > 5): ?>
  <p style="margin-top:12px"><a class="btn sub" href="recommend.php?n=<?= h($key) ?>">上位5件だけ表示する</a></p>
  <?php endif; ?>
  <?php else: ?>
  <p>該当する食材がありません。</p>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>
