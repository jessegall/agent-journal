<?php

declare(strict_types=1);

/*
 * A journal answering the link script, for the script's scenario: it keeps what the script posted in the file REPORT_FILE
 * names, and answers its status with the outcome LINK_OUTCOME names: confirmed with a key and the copy's folder COPY_FOLDER
 * names, waiting, or cancelled.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report = ['authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '', 'fields' => $_POST];
    file_put_contents((string) getenv('REPORT_FILE'), json_encode($report));
    http_response_code(202);
    echo "status=reported\n";

    return;
}

header('Content-Type: text/plain');

$outcome = getenv('LINK_OUTCOME') ?: 'confirmed';

if ($outcome === 'cancelled') {
    http_response_code(404);

    return;
}

if ($outcome === 'waiting') {
    echo "status=waiting\n";

    return;
}

echo "status=confirmed\nkey=a-key-for-the-test\ncopy=".getenv('COPY_FOLDER')."\n";
