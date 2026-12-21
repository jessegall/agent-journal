<?php

declare(strict_types=1);

/*
 * A journal answering the waiter beside a terminal chat and its process runner: it adds one line per request to the file
 * REPORT_FILE names, answers the first ask for process work with the start of PROCESS_COMMAND or of the subagent SUBAGENT_SESSION names, and has no work to wake
 * the driver with, or answers its ask for that work with the status WAKE_STATUS names. Every secret is the-value.
 */
$path = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$line = [
    'path' => $path,
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '',
    'body' => file_get_contents('php://input'),
];

file_put_contents((string) getenv('REPORT_FILE'), json_encode($line)."\n", FILE_APPEND);

$given = getenv('REPORT_FILE').'.given';

if ($path === '/hooks/journal/terminal-processes' && ! file_exists($given)) {
    touch($given);
    header('Content-Type: application/json');

    if (getenv('SUBAGENT_SESSION') !== false) {
        echo json_encode(['starts' => [], 'stops' => [], 'subagents' => [['session' => getenv('SUBAGENT_SESSION')]]]);

        return;
    }

    echo json_encode([
        'starts' => [['process' => 'process-1', 'command' => getenv('PROCESS_COMMAND'), 'key' => 'key-of-process-1']],
        'stops' => [],
    ]);

    return;
}

if ($path === '/hooks/journal/terminal-wake' && getenv('WAKE_STATUS') !== false) {
    http_response_code((int) getenv('WAKE_STATUS'));

    return;
}

if (str_starts_with((string) $path, '/secret-values/')) {
    echo 'the-value';

    return;
}

http_response_code(204);
