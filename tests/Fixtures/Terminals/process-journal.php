<?php

declare(strict_types=1);

/*
 * A journal answering the waiter beside a terminal chat and its process runner: it adds one line per request to the
 * file REPORT_FILE names, and answers the first ask for process work with the start of PROCESS_COMMAND, with its stop
 * as well when STOP_AT_ONCE is set and with the end of the part of a shell line STOPPED_PART names. It gives the
 * subagent SUBAGENT_SESSION names, interrupts the driver with each answer about process work when INTERRUPT is set, and
 * has no work to wake the driver with, or answers its ask for that work with the status WAKE_STATUS names, and answers
 * every report of a process with the status SEGMENT_STATUS names when it is set; with IS_BUSY it takes no first report.
 * A waiter that can take a line gets WAKE_LINE alongside its first start, which keeps its place with KEEPS_PLACE. With one
 * place for a process, it gives the start of QUEUED_COMMAND once process-1 reported its end, and twice, as when the first
 * answer was lost. A sign that waits for a menu gets what the file MENU_ANSWER_FILE names holds. Every secret is the-value.
 */
$path = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$line = [
    'path' => $path,
    'query' => $_SERVER['QUERY_STRING'] ?? '',
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '',
    'body' => file_get_contents('php://input'),
    'machineMark' => $_SERVER['HTTP_JOURNAL_MACHINE_MARK'] ?? '',
    'menuWaits' => $_SERVER['HTTP_JOURNAL_MENU_WAITS'] ?? '',
    'questionEnded' => $_SERVER['HTTP_JOURNAL_QUESTION_ENDED'] ?? '',
    'takesWake' => $_SERVER['HTTP_JOURNAL_TAKES_WAKE'] ?? '',
    'live' => $_SERVER['HTTP_JOURNAL_LIVE_PROCESSES'] ?? '',
    'commands' => $_SERVER['HTTP_JOURNAL_LIVE_COMMANDS'] ?? '',
    'memory' => $_SERVER['HTTP_JOURNAL_MEMORY'] ?? '',
];

file_put_contents((string) getenv('REPORT_FILE'), json_encode($line)."\n", FILE_APPEND);

if ($line['menuWaits'] !== '') {
    $answer = trim((string) file_get_contents((string) getenv('MENU_ANSWER_FILE')));

    header("Journal-Menu-Choice: {$line['menuWaits']} {$answer}");
    http_response_code(204);

    return;
}

$signal = getenv('SIGNAL_REVISION_FILE');

if ($signal !== false) {
    $name = str_repeat('a', 64);

    if ($path === "/hooks/journal/terminal-work/{$name}") {
        $revision = is_file($signal) ? file_get_contents($signal) : '';

        if ($revision === '') {
            http_response_code(404);
        }

        echo $revision;

        return;
    }

    if ($path === '/hooks/journal/processes') {
        $revision = is_file($signal) ? file_get_contents($signal) : '1';
        header("Journal-Work-Signal: {$name}:{$revision}");
        header('Journal-Container-Memory: 6442450944');
        header('Journal-Started-At: 1700000000');

        if ($revision === '2' && $line['takesWake'] === 'yes') {
            header('Journal-Wake-Way: typing');
            header('Content-Type: application/json');
            echo json_encode(['line' => "A message waits.\n", 'starts' => [], 'stops' => []]);
        } else {
            http_response_code(204);
        }

        return;
    }
}

$given = getenv('REPORT_FILE').'.given';

$isPlaceFree = getenv('QUEUED_COMMAND') !== false
    && array_any(
        file((string) getenv('REPORT_FILE')),
        static fn (string $sent): bool => str_contains($sent, 'process-1"') && str_contains($sent, 'exitCode'),
    );

$timesQueuedGiven = strlen((string) @file_get_contents("{$given}-queued"));
$isQueuedWaiting = $isPlaceFree && $timesQueuedGiven < 2;

if ($path === '/hooks/journal/processes' && $isQueuedWaiting) {
    file_put_contents("{$given}-queued", '.', FILE_APPEND);
    header('Journal-Poll-Processes: yes');
    header('Content-Type: application/json');

    echo json_encode([
        'starts' => [['process' => 'process-2', 'command' => getenv('QUEUED_COMMAND'), 'key' => 'key-of-process-2']],
        'stops' => [],
        'segments' => [],
    ]);

    return;
}

if ($path === '/hooks/journal/processes' && getenv('INTERRUPT') !== false) {
    header('Journal-Wake-Way: interrupt');
}

if ($path === '/hooks/journal/processes' && getenv('WAKE_STATUS') !== false) {
    http_response_code((int) getenv('WAKE_STATUS'));

    return;
}

if ($path === '/hooks/journal/processes' && getenv('PROCESS_COMMAND') !== false && ! file_exists($given)) {
    touch($given);
    header('Content-Type: application/json');

    $start = ['process' => 'process-1', 'command' => getenv('PROCESS_COMMAND'), 'key' => 'key-of-process-1'];

    $work = [
        'starts' => [[...$start, 'keepsPlace' => getenv('KEEPS_PLACE') !== false]],
        'stops' => getenv('STOP_AT_ONCE') !== false ? ['process-1'] : [],
        'segments' => getenv('STOPPED_PART') !== false ? [getenv('STOPPED_PART')] : [],
    ];

    if ($line['takesWake'] === 'yes' && getenv('WAKE_LINE') !== false) {
        header('Journal-Wake-Way: typing');
        $work['line'] = getenv('WAKE_LINE');
    }

    echo json_encode($work);

    return;
}

if ($path === '/hooks/journal/terminal-subagents') {
    echo json_encode(['subagents' => [['session' => getenv('SUBAGENT_SESSION')]]]);

    return;
}

$isFirstReport = getenv('IS_BUSY') !== false && ! file_exists("{$given}-report");

if ($isFirstReport && str_starts_with((string) $path, '/shell-segments/')) {
    touch("{$given}-report");
    http_response_code(503);

    return;
}

if (getenv('SEGMENT_STATUS') !== false && str_starts_with((string) $path, '/shell-segments/')) {
    http_response_code((int) getenv('SEGMENT_STATUS'));

    return;
}

if (str_starts_with((string) $path, '/line-tokens/secret/')) {
    echo 'the-value';

    return;
}

http_response_code(204);
