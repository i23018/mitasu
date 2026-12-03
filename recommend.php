<?php
// recommend.php : おすすめ食材
// 今日の達成率が最も低い栄養素を自動判定し、それを多く含む食材を提案する
// 栄養素のボタンを押せば、自分で選んだ栄養素のおすすめも見られる
require __DIR__ . '/db.php';

$pageTitle = 'おすすめ食材';
$today = date('Y-m-d');
$profile = getProfile();
$tg = targets($profile['activity']);
$totals = dayTotals($today);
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

// 並び方の指定：score＝総合スコア順（初期状態）、easy＝摂りやすさ優先
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'easy') ? 'easy' : 'score';

// その栄養素を含む食材を全件取得し、含有量と摂りやすさで並び替える
// （$key は $NUTRIENTS のキーであることを確認済みなので、列名として使ってよい）
$stmt = db()->query(
    "SELECT * FROM 11foods WHERE {$key} > 0"
);
$candidates = $stmt->fetchAll();

// 摂りやすさの点数換算（◎3＝100点／○2＝60点／△1＝30点）と表示記号
$EASE_POINT = array(3 => 100, 2 => 60, 1 => 30);
$EASE_MARK  = array(3 => '◎', 2 => '○', 1 => '△');
$EASE_LABEL = array(3 => '摂りやすい', 2 => 'ふつう', 1 => '少し手間');

// 総合スコア＝「1食分で1日の目標の何％を補えるか」（上限100）×0.7
//             ＋摂りやすさ点×0.3（スペース版プレビューと同じ計算式）
foreach ($candidates as $i => $f) {
    $ease = isset($f['ease']) && $f['ease'] !== null ? (int)$f['ease'] : 2;
    $pct = ($tg[$key] > 0) ? min(100, (float)$f[$key] / $tg[$key] * 100) : 0;
    $candidates[$i]['_ease'] = $ease;
    $candidates[$i]['_score'] = round($pct * 0.7 + $EASE_POINT[$ease] * 0.3, 1);
}
usort($candidates, function($a, $b) use ($mode, $key) {
    if ($mode === 'easy') {
        // 摂りやすさ優先：摂りやすさ→総合スコアの順
        if ($a['_ease'] !== $b['_ease']) { return $b['_ease'] - $a['_ease']; }
        if ($a['_score'] !== $b['_score']) { return $b['_score'] <=> $a['_score']; }
        return (float)$b[$key] <=> (float)$a[$key];
    }
    // 総合スコア順：スコア→含有量の順
    if ($a['_score'] !== $b['_score']) { return $b['_score'] <=> $a['_score']; }
    return (float)$b[$key] <=> (float)$a[$key];
});
$foods = array_slice($candidates, 0, 5);

require __DIR__ . '/header.php';
?>
<h1>おすすめ食材</h1>

<div class="chips">
  <?php foreach ($NUTRIENTS as $k => $nut): ?>
  <a class="chip <?= $k === $key ? 'on' : '' ?>" href="recommend.php?n=<?= h($k) ?>&mode=<?= h($mode) ?>"><?= h($nut[0]) ?></a>
  <?php endforeach; ?>
</div>

<div class="chips">
  <a class="chip <?= $mode === 'score' ? 'on' : '' ?>" href="recommend.php?n=<?= h($key) ?>&mode=score">総合スコア順</a>
  <a class="chip <?= $mode === 'easy' ? 'on' : '' ?>" href="recommend.php?n=<?= h($key) ?>&mode=easy">摂りやすさ優先</a>
</div>

<div class="card">
  <?php if ($auto && $rates[$key] < 100): ?>
  <p>今日は<strong><?= h($NUTRIENTS[$key][0]) ?></strong>が不足しているので（達成率 <?= $rates[$key] ?>％）、
  <?= h($NUTRIENTS[$key][0]) ?>を多く含む食材がおすすめです。</p>
  <?php elseif ($auto): ?>
  <p>今日はすべての栄養素が目標に達しています。参考に、
  <strong><?= h($NUTRIENTS[$key][0]) ?></strong>を多く含む食材です。</p>
  <?php else: ?>
  <p><strong><?= h($NUTRIENTS[$key][0]) ?></strong>を多く含む食材です
  （今日の達成率 <?= $rates[$key] ?>％）。</p>
  <?php endif; ?>

  <?php foreach ($foods as $i => $f): ?>
  <div class="item-row">
    <span class="nm"><span class="rank"><?= $i + 1 ?>位</span><?= h($f['name']) ?>
      <span class="small">（<?= h($f['unit']) ?>）</span><br>
      <span class="small">摂りやすさ <?= $EASE_MARK[$f['_ease']] ?> <?= h($EASE_LABEL[$f['_ease']]) ?>
      <?php if (!empty($f['ease_note'])): ?>（<?= h($f['ease_note']) ?>）<?php endif; ?></span></span>
    <span><?= h($NUTRIENTS[$key][0]) ?> <?= fmtNum($f[$key]) ?> <?= h($NUTRIENTS[$key][1]) ?>
      <?php if ($mode === 'score'): ?><br><span class="small">総合スコア <?= fmtNum($f['_score']) ?></span><?php endif; ?></span>
  </div>
  <?php endforeach; ?>
  <?php if (count($foods) === 0): ?>
  <p>該当する食材がありません。</p>
  <?php endif; ?>
</div>

<p class="small">含有量は1食分あたりの概算値です。
総合スコアは「1食分で1日の目標の何％を補えるか（上限100）×0.7＋摂りやすさ（◎100／○60／△30）×0.3」で計算しています。
「摂りやすさ優先」に切り替えると、摂りやすさ→総合スコアの順で並びます。</p>

<?php require __DIR__ . '/footer.php'; ?>
