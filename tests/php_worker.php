<?php
require __DIR__ . '/../services/php/index.php';

foreach (['lab-08', 'lab-09'] as $lab) {
    for ($i = 0; $i < 3; $i++) {
        $page = handleLabs(['path' => "$lab/index.php", 'method' => 'GET'], null);
        if ($lab === 'lab-09' && !str_contains($page['html'], 'Встреча')) {
            throw new RuntimeException('Missing topics on repeated request');
        }
        foreach ([422 => '', 200 => 'test'] as $status => $name) {
            $result = handleLabs([
                'path' => "$lab/handler.php",
                'method' => 'POST',
                'body' => "name=$name&email=test%40updspace.com&message=hello&topic=meeting",
            ], null);
            if ($result['status'] !== $status || ($status === 200 && !str_contains($result['html'], 'Спасибо'))) {
                throw new RuntimeException("Unexpected response from $lab");
            }
        }
    }
}
