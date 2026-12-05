<?php

declare(strict_types=1);

[$script, $commit, $subject, $step, $startedAt, $changedAt, $installedCommit] = $argv;

echo json_encode([
    'version' => 1,
    'commit' => $commit,
    'subject' => $subject,
    'step' => $step,
    'startedAt' => $startedAt,
    'changedAt' => $changedAt,
    'installedCommit' => $installedCommit,
], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
