<?php

declare(strict_types=1);

header('X-Journal-Probe-Release: '.getenv('JOURNAL_PROBE_RELEASE'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SERVER['REQUEST_URI'] === '/agent/mcp/v1') {
    usleep(150_000);
    header('Content-Type: text/event-stream');
    echo "event: message\ndata: {\"jsonrpc\":\"2.0\",\"id\":1,\"result\":{\"content\":[]}}\n\n";

    return;
}

echo "Ready\n";
