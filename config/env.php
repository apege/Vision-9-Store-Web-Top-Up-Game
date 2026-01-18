<?php
if (!file_exists(__DIR__ . '/../.env')) {
    die('Environment file not found');
}

$lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

foreach ($lines as $line) {
    if (str_starts_with(trim($line), '#')) continue;

    [$key, $value] = explode('=', $line, 2);
    $_ENV[$key] = trim($value);
}
