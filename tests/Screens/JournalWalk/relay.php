<?php

declare(strict_types=1);

/*
 * Hands every request of the local server to the test that started it, as a file in the folder JOURNAL_RELAY, and gives
 * the answer the test writes beside it. Run by JournalServer.
 */
$file = getenv('JOURNAL_RELAY').'/'.bin2hex(random_bytes(8));
$deadline = microtime(true) + 20;

$files = [];

foreach ($_FILES as $name => $upload) {
    $files[$name] = "{$file}.{$name}";

    move_uploaded_file($upload['tmp_name'], $files[$name]);
}

$request = [
    'method' => $_SERVER['REQUEST_METHOD'],
    'address' => $_SERVER['REQUEST_URI'],
    'headers' => getallheaders(),
    'fields' => $_POST,
    'files' => $files,
    'body' => file_get_contents('php://input'),
];

file_put_contents($file.'.new', json_encode($request));
rename($file.'.new', $file.'.request');

while (! file_exists($file.'.answer') && microtime(true) < $deadline) {
    usleep(10_000);

    clearstatcache();
}

$response = json_decode(
    (string) @file_get_contents($file.'.answer'),
    true,
) ?? [
    'status' => 504,
    'headers' => [],
    'body' => '',
];

http_response_code($response['status']);

foreach ($response['headers'] as $name => $value) {
    header("{$name}: {$value}");
}

echo $response['body'];
