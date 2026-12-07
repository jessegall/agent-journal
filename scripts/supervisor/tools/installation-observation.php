<?php

declare(strict_types=1);

$input = stream_get_contents(STDIN);

if (! isset($argv[1])) {
    exit(1);
}

$fields = explode("\0", $input);

switch ($argv[1]) {
    case 'update':
        [$commit, $subject, $step, $startedAt, $changedAt, $installedCommit] = $fields;
        $observation = [
            'version' => 1,
            'commit' => $commit,
            'subject' => $subject,
            'step' => $step,
            'startedAt' => $startedAt,
            'changedAt' => $changedAt,
            'installedCommit' => $installedCommit,
        ];

        break;
    case 'faults':
        require __DIR__.'/service-status.php';
        [$configured, $containers, $inspected, $observedAt] = $fields;
        $observation = [
            'version' => 1,
            'observedAt' => $observedAt,
            'services' => readServices($configured, $containers, $inspected, $argv[2] ?? '/observation', 3),
        ];

        break;
    default:
        exit(1);
}

echo json_encode($observation, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
