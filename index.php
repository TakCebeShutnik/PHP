<?php
/**
 * Single Vercel serverless entrypoint.
 * All routes are handled here; business logic lives in ../src/
 */

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/pages.php';

// Strip query string for routing
$path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

match ($path) {
    '/'          => page_home(),
    '/register'  => page_register(),
    '/login'     => page_login(),
    '/profile'   => page_profile(),
    '/logout'    => page_logout(),
    default      => (function () use ($path) {
        http_response_code(404);
        echo layout_head('404');
        echo layout_nav(!empty($_SESSION['username']));
        echo '<div class="card"><h1>404 — Страница не найдена</h1>'
            . '<p style="color:#555;margin-top:.5rem">Путь: ' . h($path) . '</p>'
            . '<a href="/" class="btn" style="margin-top:1rem">На главную</a></div>';
        echo layout_foot();
    })(),
};
