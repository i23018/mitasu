<?php
// ============================================================
// ミタス 栄養管理アプリ
// db.php : データベース接続と共通処理
// ============================================================

// ログイン状態をセッションで管理する（全ページ共通で開始する）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ★データベース接続情報（自分の環境に合わせて書き換えること）
$DB_HOST = 'localhost';
$DB_NAME = 'db2026';              // 授業で使うデータベース名
$DB_USER = 'ここに自分のユーザー名';  // ★自分のものに書き換える
$DB_PASS = 'ここに自分のパスワード';  // ★自分のものに書き換える

// データベースへ接続する（PDO）。接続は1回だけ行い使い回す。
// 接続できない場合は、詳細を出さずに案内画面を表示して終了する（異常系）。
function db() {
    global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $DB_USER, $DB_PASS, array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ));
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8">'
               . '<meta name="viewport" content="width=device-width, initial-scale=1">'
               . '<title>エラー | ミタス 栄養管理アプリ</title></head><body>'
               . '<h1>ミタス</h1>'
               . '<p>データベースに接続できませんでした。時間をおいて、もう一度お試しください。</p>'
               . '</body></html>';
            exit;
        }
    }
    return $pdo;
}

// アクセス元のデバイスがスマホかどうかをユーザーエージェントで判定する。
// スマホなら style-sp.css、それ以外（PC・タブレット）なら style-pc.css を読み込む。
// Androidタブレット（UAに Mobile を含まない）や iPad はPC向け表示にする。
function isSmartphone() {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    return (bool)preg_match('/(iPhone|iPod|Android.+Mobile|Windows Phone|BlackBerry)/i', $ua);
}

// HTML表示用に文字列をエスケープする
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// 数値の表示用整形（小数第1位まで、末尾の .0 は消す）
function fmtNum($v) {
    $s = number_format((float)$v, 1);
    if (substr($s, -2) === '.0') {
        $s = substr($s, 0, -2);
    }
    return $s;
}

// 栄養素の定義（キー => [表示名, 単位]）
$NUTRIENTS = array(
    'energy'  => array('エネルギー', 'kcal'),
    'protein' => array('たんぱく質', 'g'),
    'fat'     => array('脂質', 'g'),
    'carbs'   => array('炭水化物', 'g'),
    'fiber'   => array('食物繊維', 'g'),
    'calcium' => array('カルシウム', 'mg'),
    'iron'    => array('鉄', 'mg'),
    'vit_a'   => array('ビタミンA', 'µg'),
    'vit_c'   => array('ビタミンC', 'mg'),
    'vit_d'   => array('ビタミンD', 'µg'),
);

// 1日の目標値を返す。エネルギーのみ活動量で変わる。
function targets($activity) {
    $t = array(
        'energy' => 2200, 'protein' => 65, 'fat' => 60, 'carbs' => 320,
        'fiber' => 21, 'calcium' => 750, 'iron' => 7.5,
        'vit_a' => 850, 'vit_c' => 100, 'vit_d' => 8.5,
    );
    if ($activity === '低い') { $t['energy'] = 2000; }
    if ($activity === '高い') { $t['energy'] = 2600; }
    return $t;
}

// ログイン中のユーザーIDを返す（未ログインなら null）
function currentUserId() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

// ログイン中のユーザー名を返す（未ログインなら空文字）
function currentUsername() {
    return isset($_SESSION['username']) ? (string)$_SESSION['username'] : '';
}

// ログイン必須ページの入口で呼ぶ。未ログインならログイン画面へ送る。
function requireLogin() {
    if (currentUserId() === null) {
        header('Location: login.php');
        exit;
    }
    return currentUserId();
}

// ログイン状態にする（セッションIDを作り直して固定化攻撃を防ぐ）
// 権限（role）は 'user'（一般）または 'admin'（管理者）
function loginAs($userId, $username, $role = 'user') {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$userId;
    $_SESSION['username'] = (string)$username;
    $_SESSION['role'] = ($role === 'admin') ? 'admin' : 'user';
}

// ログイン中のユーザーが管理者かどうか
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// 管理者専用ページの入口で呼ぶ。未ログインならログイン画面へ、
// 一般ユーザーなら権限エラーを表示して終了する。
function requireAdmin() {
    $userId = requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>権限エラー | ミタス 栄養管理アプリ</title></head><body>'
           . '<h1>ミタス</h1>'
           . '<p>このページは管理者だけが利用できます。</p>'
           . '<p><a href="index.php">ホームへ戻る</a></p>'
           . '</body></html>';
        exit;
    }
    return $userId;
}

// CSRF対策トークン（フォーム送信が自分の画面からであることを確認する）
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// フォームに埋め込むCSRFトークンのhidden項目
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

// 送信されたCSRFトークンが正しいか確認する
function checkCsrf() {
    return isset($_POST['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals(csrfToken(), $_POST['csrf_token']);
}

// プロフィール（ユーザーごとに1件。id はユーザーIDと共通）を取得する。
// 未登録なら既定値を返す。
function getProfile($userId) {
    $stmt = db()->prepare("SELECT * FROM 11profile WHERE id = ?");
    $stmt->execute(array((int)$userId));
    $row = $stmt->fetch();
    if (!$row) {
        return array(
            'age_group' => '20代', 'allergy' => 'なし', 'activity' => 'ふつう',
            'height' => '', 'weight' => '',
        );
    }
    return $row;
}

// 指定したユーザーの、指定した日付の栄養素ごとの合計（全食品の合計）を返す
function dayTotals($date, $userId) {
    global $NUTRIENTS;
    $cols = array();
    foreach (array_keys($NUTRIENTS) as $k) {
        $cols[] = "SUM(mi.{$k} * mi.quantity) AS {$k}";
    }
    $sql = "SELECT " . implode(', ', $cols)
         . " FROM 11meals m JOIN 11meal_items mi ON mi.meal_id = m.id"
         . " WHERE m.meal_date = ? AND m.user_id = ?";
    $stmt = db()->prepare($sql);
    $stmt->execute(array($date, (int)$userId));
    $row = $stmt->fetch();
    $totals = array();
    foreach (array_keys($NUTRIENTS) as $k) {
        $totals[$k] = ($row && $row[$k] !== null) ? (float)$row[$k] : 0.0;
    }
    return $totals;
}

// 食品の読み（検索用）。漢字・ひらがな・カタカナの区別なく検索できるよう、
// 食品名に加えて読みでも照合する。複数ある読みは空白区切りで並べる。
$FOOD_YOMI = array(
    'ごはん' => 'ごはん',
    '食パン' => 'しょくぱん',
    'うどん' => 'うどん',
    '牛乳' => 'ぎゅうにゅう',
    '卵' => 'たまご',
    '納豆' => 'なっとう',
    '豆腐' => 'とうふ',
    '味噌汁' => 'みそしる',
    '鶏の唐揚げ' => 'とりのからあげ',
    '焼き鮭' => 'やきしゃけ やきざけ',
    'さばの塩焼き' => 'さばのしおやき',
    '豚の生姜焼き' => 'ぶたのしょうがやき',
    'サラダ' => 'さらだ',
    'ほうれん草のおひたし' => 'ほうれんそうのおひたし',
    'ブロッコリー' => 'ぶろっこりー',
    'にんじん' => 'にんじん',
    'トマト' => 'とまと',
    'バナナ' => 'ばなな',
    'りんご' => 'りんご',
    'ヨーグルト' => 'よーぐると',
    'チーズ' => 'ちーず',
    'アーモンド' => 'あーもんど',
    'ひじきの煮物' => 'ひじきのにもの',
    'レバー' => 'ればー',
    '牡蠣' => 'かき',
);

// 食品データベースの全件を、画面（JavaScript）で使う形に変換して返す
function foodsForJs() {
    global $NUTRIENTS, $FOOD_YOMI;
    $foods = db()->query("SELECT * FROM 11foods ORDER BY id")->fetchAll();
    $out = array();
    foreach ($foods as $f) {
        $nut = array();
        foreach (array_keys($NUTRIENTS) as $k) { $nut[$k] = (float)$f[$k]; }
        $out[] = array(
            'food_id' => (int)$f['id'], 'name' => $f['name'],
            'unit' => $f['unit'], 'nutrients' => $nut,
            'yomi' => isset($FOOD_YOMI[$f['name']]) ? $FOOD_YOMI[$f['name']] : '',
        );
    }
    return $out;
}

// 食事記録の明細（食品）を 11meal_items テーブルへ登録する。
// 食品データベースにある食品は、サーバー側で栄養素の値を取り直して保存する
// （画面から送られた値をそのまま信用しないため）。手入力の食品は栄養素を0とする。
function insertMealItems($mealId, $items) {
    global $NUTRIENTS;
    $keys = array_keys($NUTRIENTS);
    $cols = implode(', ', $keys);
    $marks = implode(', ', array_fill(0, count($keys), '?'));
    $ins = db()->prepare(
        "INSERT INTO 11meal_items (meal_id, food_id, food_name, quantity, {$cols})
         VALUES (?, ?, ?, ?, {$marks})"
    );
    $foodStmt = db()->prepare("SELECT * FROM 11foods WHERE id = ?");
    foreach ($items as $it) {
        $nut = array();
        foreach ($keys as $k) { $nut[$k] = 0; }
        $foodId = null;
        $name = isset($it['name']) ? (string)$it['name'] : '';
        if (!empty($it['food_id'])) {
            $foodStmt->execute(array((int)$it['food_id']));
            $food = $foodStmt->fetch();
            if ($food) {
                $foodId = (int)$food['id'];
                $name = $food['name'];
                foreach ($keys as $k) { $nut[$k] = (float)$food[$k]; }
            }
        }
        $name = trim($name);
        if ($name === '') { continue; }
        $qty = min(99, max(1, (int)(isset($it['qty']) ? $it['qty'] : 1)));
        $params = array($mealId, $foodId, $name, $qty);
        foreach ($keys as $k) { $params[] = $nut[$k]; }
        $ins->execute($params);
    }
}

// 食事記録の入力チェック。問題があればエラーメッセージの一覧を返す（空なら正常）。
// ルール：日付は実在する日付、食事区分は4区分のいずれか、食品は1〜20件、
// 食品名は必須で50文字以内、数量は1〜99の整数。
function validateMealInput($date, $mealType, $items) {
    $errors = array();
    $mealTypes = array('朝食', '昼食', '夕食', '間食・夜食');

    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$date, $m)
        || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        $errors[] = '日付を正しく入力してください。';
    }
    if (!in_array($mealType, $mealTypes, true)) {
        $errors[] = '食事区分を選んでください。';
    }
    if (!is_array($items) || count($items) === 0) {
        $errors[] = '食品を1つ以上追加してください。';
        return $errors;
    }
    if (count($items) > 20) {
        $errors[] = '食品は20件までです。';
    }
    foreach ($items as $it) {
        $name = isset($it['name']) ? trim((string)$it['name']) : '';
        if ($name === '') {
            $errors[] = '食品名が空の行があります。';
            break;
        }
        if (mb_strlen($name) > 50) {
            $errors[] = '食品名は50文字以内で入力してください。';
            break;
        }
    }
    foreach ($items as $it) {
        $qty = isset($it['qty']) ? $it['qty'] : null;
        if (!is_numeric($qty) || (int)$qty != $qty || (int)$qty < 1 || (int)$qty > 99) {
            $errors[] = '数量は1〜99の整数で入力してください。';
            break;
        }
    }
    return $errors;
}

// 達成率（％、整数）を栄養素ごとに計算する
function achievementRates($totals, $tg) {
    $rates = array();
    foreach ($tg as $k => $target) {
        $rates[$k] = ($target > 0) ? (int)round($totals[$k] / $target * 100) : 0;
    }
    return $rates;
}
