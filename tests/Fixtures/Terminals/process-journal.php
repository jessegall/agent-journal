<?php

declare(strict_types=1);

/*
 * A journal answering the waiter beside a terminal chat and its process runner: it adds one line per request to the
 * file REPORT_FILE names, and answers the first ask for process work with the start of PROCESS_COMMAND, with its stop as
 * well when STOP_AT_ONCE is set and with the end of the part of a shell line STOPPED_PART names. It gives the subagent
 * SUBAGENT_SESSION names, interrupts the driver with each answer about process work when INTERRUPT is set, and has no work to wake the driver with, or answers its ask for that work with the status
 * WAKE_STATUS names, and answers every report of a process with the status SEGMENT_STATUS names when it is set. Every
 * secret is the-value.
 */
$path = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$line = [
    'path' => $path,
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '',
    'body' => file_get_contents('php://input'),
];

file_put_contents((string) getenv('REPORT_FILE'), json_encode($line)."\n", FILE_APPEND);

$given = getenv('REPORT_FILE').'.given';

if ($path === '/hooks/journal/processes' && getenv('INTERRUPT') !== false) {
    header('Journal-Wake-Way: interrupt');
}

if ($path === '/hooks/journal/processes' && ! file_exists($given)) {
    touch($given);
    header('Journal-Poll-Processes: yes');
    header('Content-Type: application/json');

    echo json_encode([
        'starts' => [['process' => 'process-1', 'command' => getenv('PROCESS_COMMAND'), 'key' => 'key-of-process-1']],
        'stops' => getenv('STOP_AT_ONCE') !== false ? ['process-1'] : [],
        'segments' => getenv('STOPPED_PART') !== false ? [getenv('STOPPED_PART')] : [],
    ]);

    return;
}

if ($path === '/hooks/journal/terminal-subagents') {
    echo json_encode(['subagents' => [['session' => getenv('SUBAGENT_SESSION')]]]);

    return;
}

if ($path === '/hooks/journal/wake') {
    if (getenv('PROCESS_COMMAND') !== false && ! file_exists($given)) {
        header('Journal-Poll-Processes: yes');
    } elseif (getenv('WAKE_STATUS') !== false) {
        http_response_code((int) getenv('WAKE_STATUS'));

        return;
    } else {
        usleep(250_000);
    }
}

if (getenv('SEGMENT_STATUS') !== false && str_starts_with((string) $path, '/shell-segments/')) {
    http_response_code((int) getenv('SEGMENT_STATUS'));

    return;
}

if (str_starts_with((string) $path, '/secret-values/')) {
    echo 'the-value';

    return;
}

http_response_code(204);
