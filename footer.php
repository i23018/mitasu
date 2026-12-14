</main>
<?php if (currentUserId() !== null): ?>
<nav class="tabbar">
  <a href="index.php">ホーム</a>
  <a href="history.php">食事履歴</a>
  <a href="meal_input.php">食事入力</a>
  <a href="recommend.php">おすすめ食材</a>
  <a href="mypage.php">マイページ</a>
</nav>
<?php endif; ?>
</body>
</html>
