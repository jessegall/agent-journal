<?php

declare(strict_types=1);

/*
 * A journal answering the link script, for the script's scenario: it keeps what the script posted in the file REPORT_FILE
 * names, and answers with the folder's key, or refuses the code when LINK_OUTCOME says refused.
 */
$report = ['authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '', 'fields' => $_POST];
file_put_contents((string) getenv('REPORT_FILE'), json_encode($report));

header('Content-Type: text/plain');

if (getenv('LINK_OUTCOME') === 'refused') {
    http_response_code(422);

    return;
}

echo "status=linked\nkey=a-key-for-the-test\n";
