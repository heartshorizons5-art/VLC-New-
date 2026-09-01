<?php
require __DIR__ . '/app/bootstrap.php';
$slug = clean_slug((string)($_GET['slug'] ?? ''));
if ($slug === '' || $slug === 'home') { http_response_code(404); exit('Page not found.'); }
render_site_page($slug);
