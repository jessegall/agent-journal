<?php

declare(strict_types=1);

function request(string $path): CurlHandle
{
    $request = curl_init('http://docker'.$path);
    curl_setopt_array($request, [
        CURLOPT_UNIX_SOCKET_PATH => '/var/run/docker.sock',
        CURLOPT_TIMEOUT => 4,
        CURLOPT_FAILONERROR => true,
        CURLOPT_RETURNTRANSFER => true,
    ]);

    return $request;
}

/** @return array<string, list<array<string, mixed>>> */
function readUsage(string $project): array
{
    $filter = json_encode(['label' => ['com.docker.compose.project='.$project]], JSON_THROW_ON_ERROR);
    $report = curl_exec(request('/containers/json?filters='.rawurlencode($filter)));

    if (! is_string($report)) {
        throw new RuntimeException('The Docker Engine did not return the running services.');
    }

    $running = json_decode($report, true, flags: JSON_THROW_ON_ERROR);
    $parallel = curl_multi_init();
    $requests = [];

    foreach ($running as $container) {
        $service = $container['Labels']['com.docker.compose.service'];
        $request = request('/containers/'.$container['Id'].'/stats?stream=false');
        curl_multi_add_handle($parallel, $request);
        $requests[$service][] = $request;
    }

    do {
        curl_multi_exec($parallel, $active);

        if ($active > 0) {
            curl_multi_select($parallel, 0.25);
        }
    } while ($active > 0);

    $usage = [];

    foreach ($requests as $service => $replicas) {
        foreach ($replicas as $request) {
            $stats = json_decode(curl_multi_getcontent($request) ?? '', true);

            if (is_array($stats)) {
                $usage[$service][] = array_intersect_key($stats, array_flip(['cpu_stats', 'precpu_stats', 'memory_stats']));
            }
            curl_multi_remove_handle($parallel, $request);
        }
    }

    return $usage;
}

/** @return array{counters: array{total: int, idle: int}, machine: array<string, int|float|null>} */
function readMachine(string $previousPath): array
{
    $previous = [];

    if (is_file($previousPath)) {
        $previous = json_decode(readfile($previousPath), true, flags: JSON_THROW_ON_ERROR);
    }

    $line = strtok(readfile('/proc/stat'), "\n");
    $cpu = preg_split('/\s+/', trim((string) $line));

    if ($cpu === false || count($cpu) < 9 || $cpu[0] !== 'cpu') {
        throw new RuntimeException('The machine did not report its CPU counters.');
    }

    $idle = (int) $cpu[4] + (int) $cpu[5];
    $total = array_sum(array_map('intval', array_slice($cpu, 1, 8)));
    $elapsed = $total - ($previous['counters']['total'] ?? $total);
    $inactive = $idle - ($previous['counters']['idle'] ?? $idle);
    $memory = readMemory();

    $capacity = $memory['MemTotal'];
    $disk = disk_total_space('.');

    return [
        'counters' => ['total' => $total, 'idle' => $idle],
        'machine' => [
            'cpuPercent' => $elapsed > 0 ? round(max(0, $elapsed - $inactive) / $elapsed * 100, 1) : null,
            'memoryTotal' => $capacity,
            'memoryUsed' => $capacity - $memory['MemAvailable'],
            'diskTotal' => (int) $disk,
            'diskUsed' => (int) ($disk - disk_free_space('.')),
        ],
    ];
}

/** @return array<string, int> */
function readMemory(): array
{
    $memory = [];

    foreach (explode("\n", trim(readfile('/proc/meminfo'))) as $line) {
        [$name, $value] = explode(':', $line, 2);
        $memory[$name] = (int) trim($value) * 1024;
    }

    return $memory;
}

function readFile(string $path): string
{
    $bytes = file_get_contents($path);

    if ($bytes === false) {
        throw new RuntimeException('The machine did not report its counters.');
    }

    return $bytes;
}

function main(string $project, string $reportPath): void
{
    $report = readMachine($reportPath);
    $report['services'] = readUsage($project);
    echo json_encode($report, JSON_THROW_ON_ERROR), "\n";
}

$arguments = $_SERVER['argv'] ?? [];

if (count($arguments) !== 3) {
    throw new InvalidArgumentException('Name the Compose project and previous report.');
}

main($arguments[1], $arguments[2]);
