<?php

declare(strict_types=1);

/*
 * A journal answering a subagent that asks for its login: with the status STATUS and the file RESPONSE_FILE names, and
 * only to the token of the run together with the key of its launcher. It adds a line per request to the file
 * REPORT_FILE names. It gives CONTEXT_WINDOW as the size of the context and,
 * with it, TURN_WAITING as whether something waits for the agent.
 */
$path = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);

file_put_contents((string) getenv('REPORT_FILE'), "{$path}\n", FILE_APPEND);

if ($path === '/terminal/sessions/context-window') {
    $waiting = (string) getenv('TURN_WAITING');

    if ($waiting !== '') {
        header("Journal-Turn-Waiting: {$waiting}");
    }

    echo getenv('CONTEXT_WINDOW');

    return;
}

$isLauncher = ($_SERVER['HTTP_AUTHORIZATION'] ?? '') === 'Bearer token-of-the-run'
    && ($_POST['key'] ?? '') === 'key-of-the-launcher'
    && $path === '/terminal/sessions/login';

http_response_code($isLauncher ? (int) getenv('STATUS') : 403);

if ($isLauncher) {
    echo file_get_contents((string) getenv('RESPONSE_FILE'));
}
