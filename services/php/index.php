<?php
function handleLabs($event, $context) {
    $path = $event['path'] ?? '';
    if (!is_string($path) || !preg_match('~^lab-0[89]/(index|handler)\.php$~D', $path)) {
        return ['status' => 404, 'html' => ''];
    }
    $_SERVER['REQUEST_METHOD'] = $event['method'];
    $_POST = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        parse_str($event['body'], $_POST);
    }
    http_response_code(200);
    ob_start();
    try {
        require __DIR__ . '/' . $path;
        return ['status' => http_response_code(), 'html' => ob_get_contents()];
    } finally {
        ob_end_clean();
        $_POST = [];
    }
}
