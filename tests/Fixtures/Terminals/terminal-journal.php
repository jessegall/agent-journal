<?php

declare(strict_types=1);

/*
 * A journal answering the journal command, for the terminal scenario: it answers /up while it runs, gives the start
 * screen's choices for the driver asked for or for Claude, keeps what a chat registration posted in REPORT_FILE and
 * answers a session.
 */
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path === '/up') {
    echo 'up';
} elseif ($path === '/terminal/menus/v1/start') {
    $isCodex = ($_GET['driver'] ?? '') === 'codex';
    $values = $isCodex
        ? ['driver' => 'codex', 'account' => 'local', 'model' => 'gpt-6-luna', 'effort' => 'medium']
        : ['driver' => 'claude', 'account' => 'local', 'model' => 'sonnet', 'effort' => 'medium', 'skip' => 'off'];
    header('Content-Type: application/json');
    echo json_encode(['key' => 'start', 'title' => 'Journal', 'sections' => [], 'refreshAddress' => null, 'values' => $values]);
} elseif ($path === '/terminal/sessions') {
    $report = ['authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '', 'fields' => $_POST];
    file_put_contents((string) getenv('REPORT_FILE'), json_encode($report));
    header('Content-Type: application/json');
    echo json_encode(['session' => '01kterminalchat', 'driverLabel' => 'Claude', 'chatAddress' => 'http://journal.test/chats/01kterminalchat']);
} else {
    http_response_code(404);
}
