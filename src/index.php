<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!$user) {
    require __DIR__ . '/views/auth.php';
    exit;
}

require __DIR__ . '/views/layout.php';
