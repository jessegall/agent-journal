<?php

declare(strict_types=1);

/*
 * The shared classifier of the updater's supervisor: one row for each configured service of the installation, from the
 * complete compose configuration and the complete container list. A failing row keeps the time it was first seen in
 * the supervisor's state folder; a malformed document or an unexpected state throws, so no partial pass is published.
 */

const SAFE_NAME = '/^[A-Za-z0-9][A-Za-z0-9_.-]{0,62}$/';
const CONTAINER_STATES = ['created', 'running', 'restarting', 'removing', 'paused', 'exited', 'dead'];
const HEALTHS = ['', 'starting', 'healthy', 'unhealthy'];

/**
 * @return list<array<string, mixed>>
 */
function readServices(string $configured, string $containers, string $inspected, string $state, int $maximum): array
{
    $types = configuredTypes($configured);
    $roles = configuredRoles($configured);
    $found = listedContainers($containers, $types);
    $runs = inspectedRuns($inspected);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    ksort($types);
    $records = [];

    foreach ($types as $name => $type) {
        $observed = observedOf($roles[$name] ?? null, $found[$name] ?? null, $runs[$name] ?? null);
        $records[] = [...rowOf($name, $type, $found[$name] ?? null, $state, $maximum, $now), ...$observed];
    }

    return $records;
}

/**
 * @return array<string, string>
 */
function configuredTypes(string $path): array
{
    $document = jsonOf((string) file_get_contents($path));
    $services = is_array($document) ? ($document['services'] ?? null) : null;

    if (! is_array($services) || $services === []) {
        throw new RuntimeException('the compose configuration names no services');
    }

    $types = [];

    foreach ($services as $name => $service) {
        if (! is_string($name) || preg_match(SAFE_NAME, $name) !== 1 || ! is_array($service)) {
            throw new RuntimeException('the compose configuration holds a service that cannot be named safely');
        }

        $types[$name] = ($service['restart'] ?? 'no') === 'no' ? 'step' : 'service';
    }

    return $types;
}

/**
 * Each service's role, from its journal.role label.
 *
 * @return array<string, string>
 */
function configuredRoles(string $path): array
{
    $document = jsonOf((string) file_get_contents($path));
    $roles = [];

    foreach ($document['services'] ?? [] as $name => $service) {
        $role = $service['labels']['journal.role'] ?? null;

        if (is_string($role)) {
            $roles[$name] = $role;
        }
    }

    return $roles;
}

/**
 * How often Docker restarted each service's container and when it last started, from lines of the service, the count
 * and the start time; a missing file or line leaves the service without them.
 *
 * @return array<string, array{restarts: int, startedAt: string}>
 */
function inspectedRuns(string $path): array
{
    $runs = [];

    foreach (is_file($path) ? (file($path, FILE_IGNORE_NEW_LINES) ?: []) : [] as $line) {
        if (preg_match('/^(\S+) (\d+) (\S+)$/', trim($line), $fields) === 1) {
            $runs[$fields[1]] = ['restarts' => (int) $fields[2], 'startedAt' => $fields[3]];
        }
    }

    return $runs;
}

/**
 * What the Services page shows of a service beside its state: its role, its health, when it started and its restarts.
 *
 * @param  array{Service: string, State: string, Health: string, ExitCode: int}|null  $container
 * @param  array{restarts: int, startedAt: string}|null  $run
 * @return array<string, mixed>
 */
function observedOf(string|null $role, array|null $container, array|null $run): array
{
    return [
        'role' => $role,
        'health' => $container['Health'] ?? '',
        'startedAt' => $run['startedAt'] ?? null,
        'restarts' => $run['restarts'] ?? 0,
    ];
}

/**
 * @param  array<string, string>  $types
 * @return array<string, array{Service: string, State: string, Health: string, ExitCode: int}>
 */
function listedContainers(string $path, array $types): array
{
    $listed = trim((string) file_get_contents($path));
    $records = str_starts_with($listed, '[')
        ? jsonOf($listed)
        : array_map(jsonOf(...), array_values(array_filter(explode("\n", $listed), fn (string $line) => $line !== '')));

    if (! is_array($records)) {
        throw new RuntimeException('the container list is not a list');
    }

    $found = [];

    foreach ($records as $record) {
        $container = checkedContainer($record);
        $name = $container['Service'];

        if (isset($types[$name]) && (! isset($found[$name]) || $container['State'] === 'running')) {
            $found[$name] = $container;
        }
    }

    return $found;
}

/**
 * @return array{Service: string, State: string, Health: string, ExitCode: int}
 */
function checkedContainer(mixed $record): array
{
    if (! is_array($record)) {
        throw new RuntimeException('the container list holds a row that is not an object');
    }

    $service = $record['Service'] ?? null;
    $status = $record['State'] ?? null;
    $health = $record['Health'] ?? '';
    $exitCode = $record['ExitCode'] ?? 0;

    if (! is_string($service) || ! in_array($status, CONTAINER_STATES, true) || ! in_array($health, HEALTHS, true)) {
        throw new RuntimeException('the container list holds an unexpected state');
    }

    if (! is_int($exitCode)) {
        throw new RuntimeException('the container list holds an exit code that is not a number');
    }

    return ['Service' => $service, 'State' => $status, 'Health' => $health, 'ExitCode' => $exitCode];
}

/**
 * The code and detail of what is wrong with the service, or null when it is as it should be.
 *
 * @param  array{Service: string, State: string, Health: string, ExitCode: int}|null  $container
 * @return array{0: string, 1: array<string, int>}|null
 */
function faultOf(string $type, array|null $container): array|null
{
    if ($container === null) {
        return ['missing', []];
    }

    if ($type === 'step') {
        return $container['State'] === 'exited' && $container['ExitCode'] !== 0
            ? ['failed-step', ['exitStatus' => $container['ExitCode']]]
            : null;
    }

    if ($container['State'] !== 'running') {
        return ['stopped', $container['State'] === 'exited' ? ['exitStatus' => $container['ExitCode']] : []];
    }

    return $container['Health'] === 'unhealthy' ? ['unhealthy', []] : null;
}

/**
 * @param  array{Service: string, State: string, Health: string, ExitCode: int}|null  $container
 * @return array<string, mixed>
 */
function rowOf(string $name, string $type, array|null $container, string $state, int $maximum, DateTimeImmutable $now): array
{
    $fault = faultOf($type, $container);
    $sinceFile = "{$state}/{$name}.since";

    if ($fault === null) {
        @unlink($sinceFile);

        return ['name' => $name, 'type' => $type, 'state' => 'healthy'];
    }

    [$code, $detail] = $fault;
    $attempts = readCount("{$state}/{$name}.tries");

    return [
        'name' => $name,
        'type' => $type,
        'state' => 'failing',
        'code' => $code,
        'since' => firstSeen($sinceFile, $now),
        'attempts' => $attempts,
        'exhausted' => $attempts >= $maximum,
        'detail' => (object) $detail,
    ];
}

/**
 * The time the service was first seen failing, kept from the first failing pass until it is healthy again.
 */
function firstSeen(string $sinceFile, DateTimeImmutable $now): string
{
    if (is_file($sinceFile)) {
        $kept = trim((string) file_get_contents($sinceFile));
        $moment = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s\Z', $kept, new DateTimeZone('UTC'));

        if ($moment !== false) {
            return utcText($moment);
        }
    }

    $since = utcText($now);
    file_put_contents($sinceFile, $since."\n");

    return $since;
}

function readCount(string $path): int
{
    $text = is_file($path) ? trim((string) file_get_contents($path)) : '';

    return ctype_digit($text) ? (int) $text : 0;
}

function utcText(DateTimeImmutable $moment): string
{
    return $moment->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
}

function jsonOf(string $text): mixed
{
    try {
        return json_decode($text, true, flags: JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new RuntimeException('a probe printed malformed JSON');
    }
}
