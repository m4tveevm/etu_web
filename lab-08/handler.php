<?php
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$error = '';
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$message = $_POST['message'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    $error = 'Отправьте сообщение через форму.';
} elseif (!is_string($name) || !is_string($email) || !is_string($message)) {
    http_response_code(400);
    $error = 'Поля формы должны содержать текст.';
} else {
    $name = trim($name);
    $email = trim($email);
    $message = trim($message);
    if ($name === '' || $email === '' || $message === '') {
        http_response_code(422);
        $error = 'Ошибка: все поля должны быть заполнены!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        $error = 'Укажите корректный e-mail.';
    }
}

$escape = function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ответ на сообщение</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main>
    <?php if ($error !== ''): ?>
      <h1>Сообщение не принято</h1>
      <p role="alert"><?= $escape($error) ?></p>
    <?php else: ?>
      <h1>Спасибо, <?= $escape($name) ?>!</h1>
      <p>Ваш e-mail: <?= $escape($email) ?></p>
      <h2>Ваше сообщение</h2>
      <p class="message"><?= $escape($message) ?></p>
    <?php endif; ?>
    <a href="index.php">Назад к форме</a>
  </main>
</body>
</html>
