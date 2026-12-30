<?php

declare(strict_types=1);

const SOCKET = '/run/journal-tunnel/control.sock';
const MAX_REQUEST = 16384;
const MAX_OUTPUT = 8192;

/** Forwards bounded batches of provider output until the provider or the controller closes. */
function forward_output($controller, $output): void
{
    stream_set_blocking($output, false);
    stream_set_timeout($controller, 1);
    $second = time();
    $bytes = 0;
    $unfinished = 0;

    while (!feof($output)) {
        $read = [$controller, $output];
        $write = $except = [];
        if (stream_select($read, $write, $except, null) === false || in_array($controller, $read, true)) {
            return;
        }

        $batch = fread($output, MAX_OUTPUT);
        if ($batch === false) {
            return;
        }

        $now = time();
        if ($now !== $second) {
            $second = $now;
            $bytes = 0;
        }

        $length = strlen($batch);
        $firstBreak = strpos($batch, "\n");
        $lastBreak = strrpos($batch, "\n");
        if ($unfinished + ($firstBreak === false ? $length : $firstBreak) > MAX_OUTPUT) {
            return;
        }

        $unfinished = $lastBreak === false ? $unfinished + $length : $length - $lastBreak - 1;
        $bytes += $length;
        if ($bytes > MAX_OUTPUT || fwrite($controller, $batch) !== $length) {
            return;
        }
    }
}

/** Starts one allowed provider for the lifetime of the controller connection. */
function serve_tunnel($controller): void
{
    stream_set_timeout($controller, 1);
    $line = fgets($controller, MAX_REQUEST + 1);
    if ($line === false || !str_ends_with($line, "\n")) {
        return;
    }

    $request = json_decode($line, true);
    $command = $request['command'] ?? [];
    $environment = $request['environment'] ?? [];
    $keys = match ($command[0] ?? '') {
        '/opt/sharing/bin/ngrok' => ['NGROK_AUTHTOKEN'],
        '/opt/sharing/bin/tunler' => ['TUNLER_HOST', 'TUNLER_SECRET'],
        default => [],
    };

    if ($keys === [] || !is_array($environment) || array_keys($environment) !== $keys) {
        return;
    }

    foreach ([...$command, ...array_values($environment)] as $value) {
        if (!is_string($value) || str_contains($value, "\0")) {
            return;
        }
    }

    $process = @proc_open($command, [
        ['file', '/dev/null', 'r'],
        ['pipe', 'w'],
        ['redirect', 1],
    ], $pipes, '/tmp', [...$environment, 'HOME' => '/tmp']);
    if ($process === false) {
        return;
    }

    try {
        forward_output($controller, $pipes[1]);
    } finally {
        fclose($pipes[1]);
        if (proc_get_status($process)['running']) {
            proc_terminate($process, 9);
        }
        proc_close($process);
    }
}

umask(0077);
if (file_exists(SOCKET)) {
    unlink(SOCKET);
}

$server = stream_socket_server('unix://'.SOCKET);
if ($server === false) {
    exit(1);
}

while (($controller = stream_socket_accept($server, -1)) !== false) {
    try {
        serve_tunnel($controller);
    } catch (Throwable) {
        // Provider requests and output can contain credentials.
    } finally {
        fclose($controller);
    }
}
