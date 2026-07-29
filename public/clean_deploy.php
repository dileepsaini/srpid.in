<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

$secret = 'PA_S3cr3t_T0ken_XYz098!';

if (!isset($_GET['token']) || $_GET['token'] !== $secret) {
    http_response_code(403);
    exit('Access denied');
}

$repoPath = '/home/ordextxb/srpid.in';

$output = "=== Git Reset & Pull ===\n";
$output .= shell_exec("cd $repoPath && git reset --hard origin/main 2>&1 && git pull origin main 2>&1") ?: "No output\n";

$output .= "\n=== Permission Update ===\n";
$output .= shell_exec("cd $repoPath && php artisan permission:update 2>&1") ?: "Permission update returned nothing\n";

$output .= "\n=== Optimize Clear ===\n";
$output .= shell_exec("cd $repoPath && php artisan optimize:clear 2>&1") ?: "Optimize returned nothing\n";

echo "<pre>$output</pre>";
?>
