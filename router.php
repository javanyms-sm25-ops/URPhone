<?php
// Router for the PHP development server, not an entry point for Apache.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
if ($path === '/' || $path === '/admin/' || $path === '/admin') {
    return false;
}
if (preg_match('~^/(?:admin/)?[a-z_]+\.php$~D', $path)
    && !in_array($path, ['/setup_db.php', '/router.php'], true) && is_file(__DIR__ . $path)) {
    return false;
}
if (preg_match('~^/assets/[^\\\\\x00-\x1f]+\.(?:png|webp|jpe?g|gif|css|js|woff2?)$~iD', $path)
    && !str_contains($path, '..') && is_file(__DIR__ . $path)) {
    return false;
}
http_response_code(404);
echo 'Not found.';
