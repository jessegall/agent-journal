<?php

declare(strict_types=1);

/*
 * A journal answering the journal command, for the terminal scenario: it serves the archive BUNDLE_FILE names under
 * its digest, answers /up while it runs, gives the start screen's choices for the program asked for or for Claude, keeps
 * what a chat registration posted in REPORT_FILE and answers a session.
 */
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$bundle = (string) getenv('BUNDLE_FILE');
$digest = hash_file('sha256', $bundle);

if ($path === '/up') {
    echo 'up';
} elseif ($path === '/terminal/bundle') {
    header('Content-Type: application/json');
    echo json_encode(['digest' => $digest]);
} elseif ($path === "/terminal/bundle/{$digest}") {
    header('Content-Type: application/x-tar');
    readfile($bundle);
} elseif ($path === '/terminal/menus/v1/start') {
    $isCodex = ($_GET['program'] ?? '') === 'codex';
    $values = $isCodex
        ? ['program' => 'codex', 'account' => 'local', 'model' => 'gpt-6-luna', 'effort' => 'medium']
        : ['program' => 'claude', 'account' => 'local', 'model' => 'sonnet', 'effort' => 'medium'];
    header('Content-Type: application/json');
    echo json_encode(['key' => 'start', 'title' => 'Journal', 'sections' => [], 'refreshAddress' => null, 'values' => $values]);
} elseif ($path === '/terminal/sessions') {
    $report = ['authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '', 'fields' => $_POST];
    file_put_contents((string) getenv('REPORT_FILE'), json_encode($report));
    header('Content-Type: application/json');
    echo json_encode(['session' => '01kterminalchat', 'programLabel' => 'Claude']);
} else {
    http_response_code(404);
}
