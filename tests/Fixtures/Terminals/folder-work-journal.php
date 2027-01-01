<?php

declare(strict_types=1);

/*
 * A journal with work for a folder of a machine: it adds one line per request to the file REPORT_FILE names, gives the
 * command of WORK_COMMAND with the input of WORK_INPUT once, then refuses the key, and answers a report of output with
 * the status OUTPUT_STATUS names.
 */
$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$line = [
    'path' => $path,
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '',
    'body' => file_get_contents('php://input'),
];

file_put_contents((string) getenv('REPORT_FILE'), json_encode($line)."\n", FILE_APPEND);

$given = getenv('REPORT_FILE').'.given';

if ($path === '/folder-work/next' && file_exists($given)) {
    http_response_code(401);

    return;
}

if ($path === '/folder-work/next') {
    touch($given);

    echo json_encode([
        'id' => 'work1',
        'command' => getenv('WORK_COMMAND'),
        'installation' => '01jinstallation',
        'input' => base64_encode((string) getenv('WORK_INPUT')),
    ]);

    return;
}

if (str_ends_with($path, '/output')) {
    http_response_code((int) getenv('OUTPUT_STATUS'));
}
