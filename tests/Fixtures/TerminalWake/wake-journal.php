<?php

declare(strict_types=1);

/*
 * A mock journal for the waiter beside a terminal driver: the first wake question gets the line with the way named in
 * WAKE_WAY, every later question for work or processes is refused so the waiter ends, and a sign is taken without an
 * answer.
 */

$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$asked = (string) getenv('ASKED_FILE');

if (! in_array(basename($path), ['wake', 'processes'], true)) {
    http_response_code(204);

    return;
}

if (file_exists($asked)) {
    http_response_code(401);

    return;
}

touch($asked);

header('Journal-Wake-Way: '.getenv('WAKE_WAY'));

echo 'A message waits for you.';
