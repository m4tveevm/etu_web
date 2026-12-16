<?php
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo '<a href="index.php">К форме</a>';
    return;
}

$field = function ($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};

require __DIR__ . '/topics.php';
$name = $field('name');
$email = $field('email');
$topic = $field('topic');
$message = $field('message');

if ($name === '') {
    $error = 'Введите имя.';
} elseif ($message === '') {
    $error = 'Введите сообщение.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Проверьте e-mail.';
} elseif (!isset($topics[$topic])) {
    $error = 'Выберите тему.';
} elseif (mb_strlen($name) > 80 || mb_strlen($message) > 1000) {
    $error = 'Слишком длинное имя или сообщение.';
}

if (isset($error)) {
    http_response_code(422);
    require __DIR__ . '/index.php';
    return;
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Сообщение</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h1>Спасибо, <?= htmlspecialchars($name) ?>!</h1>
  <p>E-mail: <?= htmlspecialchars($email) ?></p>
  <p>Тема: <?= $topics[$topic] ?></p>
  <p class="message"><?= htmlspecialchars($message) ?></p>
  <a href="index.php">Назад к форме</a>
</body>
</html>
