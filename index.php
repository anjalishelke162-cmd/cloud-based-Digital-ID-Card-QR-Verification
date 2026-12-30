<?php
declare(strict_types=1);

// Open the project root at http://localhost/Id while keeping the web entry point
// and public assets inside /public.
$publicPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Id/index.php')), '/') . '/public/';
header('Location: ' . $publicPath, true, 302);
exit;
