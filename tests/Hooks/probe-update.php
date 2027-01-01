<?php

declare(strict_types=1);

// Run in a test container with the front door address, duration in seconds, and a read-only MCP request file.
// JOURNAL_PROBE_TOKEN can supply the test agent's bearer token.

const PROBE_INTERVAL = 100_000_000;
const PROBE_PAGE_LIMIT = 1_000;

/**
 * Starts a request while the preceding page and tool calls are still in flight.
 *
 * @param  array<int, mixed>  $options
 */
function sendProbe(CurlMultiHandle $requests, string $address, array $options = []): CurlHandle
{
    $request = curl_init($address);
    curl_setopt_array($request, $options + [CURLOPT_HEADER => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    curl_multi_add_handle($requests, $request);

    return $request;
}

/**
 * Whether the tool returned a result, including one sent as an MCP event stream.
 */
function toolSucceeded(string $body): bool
{
    $answers = [$body];

    foreach (explode("\n", $body) as $line) {
        if (str_starts_with($line, 'data:')) {
            $answers[] = substr($line, 5);
        }
    }

    foreach ($answers as $answer) {
        $decoded = json_decode($answer, true);

        if (isset($decoded['result']) && ! ($decoded['result']['isError'] ?? false)) {
            return true;
        }
    }

    return false;
}

/**
 * Reports any unusable answer or page taking more than a second, without printing response bodies.
 *
 * @param  array{kind: string, scheduled: int}  $sent
 * @return array{kind: string, status: int, elapsed_ms: int, accepted: bool, release: string}
 */
function probeResult(CurlHandle $request, array $sent, int $result, bool $allowsHold): array
{
    $status = (int) curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    $elapsed = (int) ceil((hrtime(true) - $sent['scheduled']) / 1_000_000);
    $httpPassed = $result === CURLE_OK && $status >= 200 && $status < 300;
    $size = curl_getinfo($request, CURLINFO_HEADER_SIZE);
    $content = curl_multi_getcontent($request) ?? '';
    $release = '';

    foreach (explode("\n", substr($content, 0, $size)) as $header) {
        if (str_starts_with(strtolower($header), 'x-journal-probe-release:')) {
            $release = trim(substr($header, strlen('x-journal-probe-release:')));
        }
    }

    $accepted = match ($sent['kind']) {
        'page' => $httpPassed && ($allowsHold || $elapsed <= PROBE_PAGE_LIMIT),
        'tool' => $httpPassed && toolSucceeded(substr($content, $size)),
        'callback' => $httpPassed,
    };

    return [
        'kind' => $sent['kind'],
        'status' => $status,
        'elapsed_ms' => $elapsed,
        'accepted' => $accepted,
        'release' => $release,
    ];
}

if ($argc !== 4 || ! is_numeric($argv[2]) || (float) $argv[2] <= 0) {
    fwrite(STDERR, "Usage: php tests/Hooks/probe-update.php BASE_URL SECONDS MCP_REQUEST_FILE\n");
    exit(2);
}

$address = rtrim($argv[1], '/');
$body = file_get_contents($argv[3]);

if ($body === false || (json_decode($body, true)['method'] ?? '') !== 'tools/call') {
    fwrite(STDERR, "Provide a JSON-RPC tools/call request for a read-only tool.\n");
    exit(2);
}

$headers = ['Content-Type: application/json', 'Accept: application/json, text/event-stream'];
$token = getenv('JOURNAL_PROBE_TOKEN');
$tokenFile = getenv('JOURNAL_PROBE_TOKEN_FILE');

if (is_string($tokenFile) && $tokenFile !== '') {
    $token = file_get_contents($tokenFile);
}

$callback = getenv('JOURNAL_PROBE_CALLBACK');
$done = getenv('JOURNAL_PROBE_DONE');
$followsHeldUpdate = getenv('JOURNAL_PROBE_MODE') === 'held';

if (is_string($token) && $token !== '') {
    $headers[] = 'Authorization: Bearer '.$token;
}

$requests = curl_multi_init();
$scheduled = hrtime(true);
$end = $scheduled + (int) ((float) $argv[2] * 1_000_000_000);
$pending = [];
$failures = 0;

while ($scheduled < $end || $pending !== []) {
    $now = hrtime(true);

    if (is_string($done) && $done !== '' && is_file($done)) {
        $end = min($end, $now + 1_000_000_000);
    }

    if ($scheduled < $end && $now >= $scheduled) {
        $options = [
            CURLOPT_FOLLOWLOCATION => $followsHeldUpdate,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_TIMEOUT => $followsHeldUpdate ? 60 : 15,
        ];
        $page = sendProbe($requests, $address.'/login', $options);
        $tool = sendProbe($requests, $address.'/agent/mcp/v1', [
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            ...$options,
        ]);
        $pending[spl_object_id($page)] = ['kind' => 'page', 'scheduled' => $scheduled];
        $pending[spl_object_id($tool)] = ['kind' => 'tool', 'scheduled' => $scheduled];

        if (is_string($callback) && $callback !== '') {
            $hook = sendProbe($requests, $callback, [CURLOPT_POSTFIELDS => '{}']);
            $pending[spl_object_id($hook)] = ['kind' => 'callback', 'scheduled' => $scheduled];
        }

        $scheduled += PROBE_INTERVAL;
    }

    curl_multi_exec($requests, $running);

    while ($answer = curl_multi_info_read($requests)) {
        $request = $answer['handle'];
        $key = spl_object_id($request);
        $record = probeResult($request, $pending[$key], $answer['result'], $followsHeldUpdate);
        $failures += (int) ! $record['accepted'];
        echo json_encode($record), "\n";
        curl_multi_remove_handle($requests, $request);
        unset($pending[$key]);
    }

    $wait = max(0, min(PROBE_INTERVAL, $scheduled - hrtime(true)));

    if ($scheduled >= $end && $pending !== []) {
        $wait = PROBE_INTERVAL;
    }

    if ($pending === []) {
        usleep(intdiv($wait, 1_000));
    } elseif (curl_multi_select($requests, $wait / 1_000_000_000) === -1) {
        usleep(intdiv($wait, 1_000));
    }
}

exit($failures === 0 ? 0 : 1);
