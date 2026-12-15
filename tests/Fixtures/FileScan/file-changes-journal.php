<?php

declare(strict_types=1);

/*
 * A stand-in journal for the folder scan: it keeps each report it takes as a numbered file in REPORT_FOLDER, and
 * refuses every report while the file REFUSE_FILE exists.
 */

$folder = (string) getenv('REPORT_FOLDER');

if (file_exists((string) getenv('REFUSE_FILE'))) {
    http_response_code(503);

    return;
}

$number = count(glob("{$folder}/*.json") ?: []) + 1;

file_put_contents(sprintf('%s/%03d.json', $folder, $number), (string) file_get_contents('php://input'));

http_response_code(204);
