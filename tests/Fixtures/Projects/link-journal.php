<?php

declare(strict_types=1);

/*
 * A journal answering the link script's report, for the script's scenario: it keeps what the script posted in the
 * file REPORT_FILE names and answers a key and the copy's folder COPY_FOLDER names.
 */
$report = ['authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '', 'fields' => $_POST];
file_put_contents((string) getenv('REPORT_FILE'), json_encode($report));
header('Content-Type: text/plain');
echo 'key=a-key-for-the-test'."\n".'copy='.getenv('COPY_FOLDER')."\n";
