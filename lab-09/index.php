<?php
date_default_timezone_set('Europe/Moscow');
require_once __DIR__ . '/topics.php';
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Обратная связь</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h1>Обратная связь</h1>
  <time datetime="<?= date('c') ?>"><?= date('d.m.Y H:i:s') ?> МСК</time>

  <?php if (isset($error)): ?>
    <p role="alert"><?= $error ?></p>
  <?php endif; ?>

  <form action="handler.php" method="post">
    <label for="name">Имя</label>
    <input id="name" name="name" required maxlength="80"
           value="<?= htmlspecialchars($name ?? '') ?>">

    <label for="email">E-mail</label>
    <input id="email" name="email" type="email" required
           value="<?= htmlspecialchars($email ?? '') ?>">

    <label for="topic">Тема</label>
    <select id="topic" name="topic">
      <?php foreach ($topics as $key => $title): ?>
        <option value="<?= $key ?>" <?= ($topic ?? '') === $key ? 'selected' : '' ?>>
          <?= $title ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label for="message">Сообщение</label>
    <textarea id="message" name="message" required rows="5"
              maxlength="1000"><?= htmlspecialchars($message ?? '') ?></textarea>

    <button>Отправить</button>
  </form>
</body>
</html>
