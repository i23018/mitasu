-- ============================================================
-- ミタス 栄養管理アプリ データベース構築用SQL
-- 使い方：データベース（db2026）を選んだ状態で、このファイルを実行する
-- ※すでにテーブルがある状態で再実行すると、食品データなどが重複します
-- ※旧版で作成済みの 11foods には ease／ease_note 列がありません。その場合は
--   ALTER TABLE 11foods ADD COLUMN ease TINYINT, ADD COLUMN ease_note VARCHAR(50);
--   を実行してから、食品データを入れ直してください
-- ※ログイン認証の追加前（11users がない状態）で作成済みの場合は、
--   このファイルの 11users 作成とデモユーザー登録を実行したうえで、
--   ALTER TABLE 11meals ADD COLUMN user_id INT NOT NULL DEFAULT 1;
--   を実行してください（既存の記録はデモユーザーのものになります）
-- ※管理者権限の追加前（11users に role 列がない状態）で作成済みの場合は、
--   ALTER TABLE 11users ADD COLUMN role VARCHAR(10) NOT NULL DEFAULT 'user';
--   を実行し、下の管理者ユーザー登録（11users と 11profile の id=2）も
--   実行してください
-- ============================================================

-- ユーザー（ログイン認証用。パスワードはハッシュ化して保存する。
-- role は権限で、'user'＝一般、'admin'＝管理者）
CREATE TABLE IF NOT EXISTS 11users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(20) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- プロフィール（ユーザーごとに1件。id は 11users の id と共通）
CREATE TABLE IF NOT EXISTS 11profile (
  id INT PRIMARY KEY,
  age_group VARCHAR(10),
  allergy VARCHAR(100),
  activity VARCHAR(10),
  height DECIMAL(5,1),
  weight DECIMAL(5,1),
  FOREIGN KEY (id) REFERENCES 11users(id) ON DELETE CASCADE
);

-- 食品データベース（1食分あたりの栄養素の概算値）
CREATE TABLE IF NOT EXISTS 11foods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  unit VARCHAR(20),
  energy DECIMAL(7,1),
  protein DECIMAL(6,1),
  fat DECIMAL(6,1),
  carbs DECIMAL(6,1),
  fiber DECIMAL(6,1),
  calcium DECIMAL(7,1),
  iron DECIMAL(6,1),
  vit_a DECIMAL(8,1),
  vit_c DECIMAL(6,1),
  vit_d DECIMAL(6,1),
  ease TINYINT,
  ease_note VARCHAR(50)
);

-- 食事記録（1回の食事。user_id で持ち主を区別する）
CREATE TABLE IF NOT EXISTS 11meals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  meal_date DATE NOT NULL,
  meal_type VARCHAR(10) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES 11users(id) ON DELETE CASCADE
);

-- 食事記録の明細（食事に含まれる食品。栄養素は登録時点の値をコピーして持つ）
CREATE TABLE IF NOT EXISTS 11meal_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  meal_id INT NOT NULL,
  food_id INT,
  food_name VARCHAR(50) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  energy DECIMAL(7,1),
  protein DECIMAL(6,1),
  fat DECIMAL(6,1),
  carbs DECIMAL(6,1),
  fiber DECIMAL(6,1),
  calcium DECIMAL(7,1),
  iron DECIMAL(6,1),
  vit_a DECIMAL(8,1),
  vit_c DECIMAL(6,1),
  vit_d DECIMAL(6,1),
  FOREIGN KEY (meal_id) REFERENCES 11meals(id) ON DELETE CASCADE
);

-- デモユーザー（ユーザー名 demo／パスワード demo1234。発表・動作確認用）
INSERT INTO 11users (id, username, password_hash, role)
VALUES (1, 'demo', '$2y$10$GLVsDLIP2Aq8GIlOuV8Ni.G9UFRA.3xHYftsnBPUfZWYEwzW8Gzui', 'user');

-- 管理者ユーザー（ユーザー名 admin／パスワード admin1234。
-- 初期パスワードのまま使わず、運用時は変更すること）
INSERT INTO 11users (id, username, password_hash, role)
VALUES (2, 'admin', '$2y$10$5kK0AQbliTQjR/RUSG8XUusHEb1YfgVUNXI7vjEpK6JgDPf85FoSu', 'admin');

-- デモユーザーと管理者のプロフィール初期値
INSERT INTO 11profile (id, age_group, allergy, activity, height, weight)
VALUES (1, '20代', 'なし', 'ふつう', NULL, NULL),
       (2, '20代', 'なし', 'ふつう', NULL, NULL);

-- 食品データ（25品目）
INSERT INTO 11foods (name, unit, energy, protein, fat, carbs, fiber, calcium, iron, vit_a, vit_c, vit_d, ease, ease_note) VALUES
('ごはん', '1杯（150g）', 234, 3.8, 0.5, 55.7, 0.5, 5, 0.2, 0, 0, 0, 2, '主食として毎日摂れる'),
('食パン', '1枚（60g）', 149, 5.6, 2.6, 26.6, 1.3, 17, 0.3, 0, 0, 0, 3, 'そのまま食べられる'),
('うどん', '1玉（250g）', 263, 6.5, 1.0, 54.0, 2.0, 15, 0.5, 0, 0, 0, 2, 'ゆでるだけ'),
('牛乳', '1杯（200ml）', 134, 6.6, 7.8, 9.6, 0, 220, 0, 76, 2, 0.6, 3, '飲むだけ'),
('卵', '1個（50g）', 76, 6.2, 5.2, 0.2, 0, 23, 0.9, 75, 0, 0.9, 2, 'ゆでる・焼くだけ'),
('納豆', '1パック（50g）', 100, 8.3, 5.0, 6.1, 3.4, 45, 1.7, 0, 0, 0, 3, 'そのまま食べられる'),
('豆腐', '1/3丁（100g）', 72, 6.6, 4.2, 1.6, 0.4, 93, 0.9, 0, 0, 0, 3, 'そのまま食べられる'),
('味噌汁', '1杯', 40, 2.2, 1.0, 5.0, 0.8, 30, 0.5, 10, 1, 0, 2, '汁物で摂りやすい'),
('鶏の唐揚げ', '1皿（100g）', 290, 16.0, 20.0, 8.0, 0.3, 10, 0.6, 15, 1, 0.2, 1, '揚げ物で調理の手間がかかる'),
('焼き鮭', '1切れ（80g）', 133, 17.9, 6.4, 0.1, 0, 12, 0.4, 26, 1, 25.6, 2, '焼くだけ'),
('さばの塩焼き', '1切れ（100g）', 247, 20.6, 16.8, 0.2, 0, 12, 1.1, 14, 0, 11.0, 2, '焼くだけ'),
('豚の生姜焼き', '1皿（100g）', 230, 17.0, 13.0, 6.0, 0.5, 8, 0.7, 5, 2, 0.3, 2, '炒めるだけ'),
('サラダ', '1皿（100g）', 20, 1.0, 0.2, 4.0, 1.5, 30, 0.4, 60, 15, 0, 3, 'そのまま食べられる'),
('ほうれん草のおひたし', '1皿（80g）', 16, 2.6, 0.3, 2.5, 2.9, 79, 1.6, 280, 15, 0, 2, 'ゆでて和えるだけ'),
('ブロッコリー', '1皿（80g）', 30, 3.5, 0.4, 4.2, 3.6, 31, 0.8, 54, 96, 0, 2, 'ゆでる・レンチンだけ'),
('にんじん', '1/2本（50g）', 18, 0.3, 0.1, 4.4, 1.4, 14, 0.1, 345, 2, 0, 2, '生でも加熱でも食べられる'),
('トマト', '1個（150g）', 28, 1.1, 0.2, 5.9, 1.5, 11, 0.3, 75, 23, 0, 3, 'そのまま食べられる'),
('バナナ', '1本（100g）', 86, 1.1, 0.2, 22.5, 1.1, 6, 0.3, 5, 16, 0, 3, 'そのまま食べられる'),
('りんご', '1個（250g）', 135, 0.5, 0.5, 36.0, 3.8, 8, 0.3, 8, 10, 0, 3, 'そのまま食べられる'),
('ヨーグルト', '1個（100g）', 62, 3.6, 3.0, 4.9, 0, 120, 0, 33, 1, 0.1, 3, 'そのまま食べられる'),
('チーズ', '1枚（20g）', 68, 4.5, 5.2, 0.3, 0, 126, 0.1, 46, 0, 0.1, 3, 'そのまま食べられる'),
('アーモンド', '10粒（14g）', 84, 3.0, 7.4, 2.7, 1.5, 34, 0.5, 0, 0, 0, 3, 'そのまま・少量で効率的'),
('ひじきの煮物', '1皿（50g）', 45, 1.5, 1.0, 8.0, 2.7, 70, 1.4, 110, 0, 0, 1, '煮物で調理の手間がかかる'),
('レバー', '1皿（50g）', 55, 9.4, 1.6, 0.3, 0, 4, 4.5, 7000, 10, 0.1, 1, '調理の手間と好き嫌いがある'),
('牡蠣', '5個（100g）', 60, 6.6, 1.4, 4.7, 0, 88, 1.9, 13, 3, 0, 1, '季節や価格で入手しにくい');

-- サンプル記録（デモユーザーの記録として、今日の日付で入ります。
-- 不要ならこのブロックを消してから実行）
INSERT INTO 11meals (user_id, meal_date, meal_type) VALUES (1, CURDATE(), '朝食');
SET @m1 = LAST_INSERT_ID();
INSERT INTO 11meal_items (meal_id, food_id, food_name, quantity, energy, protein, fat, carbs, fiber, calcium, iron, vit_a, vit_c, vit_d)
SELECT @m1, id, name, 1, energy, protein, fat, carbs, fiber, calcium, iron, vit_a, vit_c, vit_d
FROM 11foods WHERE name IN ('ごはん', '味噌汁', '卵');

INSERT INTO 11meals (user_id, meal_date, meal_type) VALUES (1, CURDATE(), '昼食');
SET @m2 = LAST_INSERT_ID();
INSERT INTO 11meal_items (meal_id, food_id, food_name, quantity, energy, protein, fat, carbs, fiber, calcium, iron, vit_a, vit_c, vit_d)
SELECT @m2, id, name, 1, energy, protein, fat, carbs, fiber, calcium, iron, vit_a, vit_c, vit_d
FROM 11foods WHERE name IN ('鶏の唐揚げ', 'ごはん', 'サラダ');
