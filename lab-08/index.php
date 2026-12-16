<?php
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
date_default_timezone_set('Europe/Moscow');
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Динамическая страница</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main>
    <h1>Динамическая страница</h1>
    <p>Московское время: <time datetime="<?= date('c') ?>"><?= date('d.m.Y H:i:s') ?></time></p>
    <h2>Обратная связь</h2>
    <form action="handler.php" method="post">
      <label for="name">Имя</label>
      <input id="name" name="name" autocomplete="name" required>
      <label for="email">E-mail</label>
      <input id="email" name="email" type="email" autocomplete="email" required>
      <label for="message">Сообщение</label>
      <textarea id="message" name="message" rows="6" required></textarea>
      <button type="submit">Отправить</button>
    </form>
  </main>
</body>
</html>
