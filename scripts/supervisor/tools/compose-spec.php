<?php

declare(strict_types=1);

/** @return array<array-key, mixed> */
function readSpec(string $line): array
{
    $specification = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

    if (! is_array($specification) || ! is_array($specification['services'] ?? null)) {
        exit(1);
    }

    return $specification;
}

/** @return array{type: string, source: string, target: string, bind: array{create_host_path: bool}} */
function mount(string $source, string $target): array
{
    return [
        'type' => 'bind',
        'source' => $source,
        'target' => $target,
        'bind' => ['create_host_path' => false],
    ];
}

/**
 * @param  array<array-key, mixed>  $specification
 * @return array<array-key, mixed>
 */
function addMount(array $specification, string $source, string $target): array
{
    if (! isset($specification['services']['agent-docker'])) {
        exit(1);
    }

    $daemon = &$specification['services']['agent-docker'];
    $volumes = $daemon['volumes'] ?? [];

    foreach ($volumes as $volume) {
        $existing = rtrim($volume['target'], '/');

        if ($existing === $target || str_starts_with($target.'/', $existing.'/')) {
            exit(1);
        }
    }

    $daemon['volumes'][] = mount($source, $target);

    return $specification;
}

/**
 * @param  array<array-key, mixed>  $specification
 * @param  list<string>  $images
 * @return array<array-key, mixed>
 */
function replaceImages(array $specification, array $images): array
{
    $roles = [
        'app' => ['app', 'queue', 'dispatcher', 'scheduler', 'ticker', 'reverb'],
        'share' => ['share'],
        'web' => ['web'],
    ];

    foreach (array_values($roles) as $index => $services) {
        $image = $images[$index] ?? '';

        if (! preg_match('/^sha256:[a-f0-9]{64}$/D', $image)) {
            exit(1);
        }

        foreach ($services as $service) {
            if (isset($specification['services'][$service])) {
                $specification['services'][$service]['image'] = $image;
            }
        }
    }

    return $specification;
}

/**
 * @param  array<array-key, mixed>  $values
 * @return array<array-key, mixed>
 */
function literalValues(array $values): array
{
    return array_map(
        fn (mixed $value) => match (true) {
            is_array($value) => literalValues($value),
            is_string($value) => str_replace('$', '$$', $value),
            default => $value,
        },
        $values,
    );
}

/**
 * @param  array<array-key, mixed>  $values
 * @return array<array-key, mixed>
 */
function canonical(array $values): array
{
    if (! array_is_list($values)) {
        ksort($values);
    }

    return array_map(fn (mixed $value) => is_array($value) ? canonical($value) : $value, $values);
}

/**
 * @param  array<array-key, mixed>  $inspection
 * @return array<array-key, mixed>
 */
function containerPolicy(array $inspection): array
{
    $config = $inspection['Config'];
    $host = $inspection['HostConfig'];
    unset($config['Hostname'], $config['Labels']['com.docker.compose.config-hash']);
    unset($host['Binds'], $host['Mounts']);

    return canonical([$inspection['Image'], $config, $host, array_keys($inspection['NetworkSettings']['Networks'])]);
}

function verifyMount(string $before, string $after, string $source, string $destination): bool
{
    $old = json_decode($before, true, flags: JSON_THROW_ON_ERROR);
    $new = json_decode($after, true, flags: JSON_THROW_ON_ERROR);
    $added = array_filter($new['Mounts'], fn (array $mount) => $mount['Destination'] === $destination);
    $remaining = array_filter($new['Mounts'], fn (array $mount) => $mount['Destination'] !== $destination);

    if (count($added) !== 1 || canonical(array_values($remaining)) !== canonical($old['Mounts'])) {
        return false;
    }

    $mount = reset($added);

    return $mount['Type'] === 'bind'
        && $mount['Source'] === $source
        && containerPolicy($old) === containerPolicy($new);
}

/** @param list<string> $protected */
function verifyBoundary(string $inspection, array $protected, string $credentialVolume): bool
{
    $container = json_decode($inspection, true, flags: JSON_THROW_ON_ERROR);
    $host = $container['HostConfig'];

    if ($host['Privileged'] || ($host['CapAdd'] ?? []) !== []) {
        return false;
    }

    foreach (['NetworkMode', 'PidMode', 'IpcMode', 'UTSMode', 'CgroupnsMode'] as $mode) {
        $namespace = $host[$mode] ?? '';

        if ($namespace === 'host' || str_starts_with($namespace, 'container:')) {
            return false;
        }
    }

    if (($host['UsernsMode'] ?? '') === 'host') {
        return false;
    }

    foreach ($container['Config']['Env'] ?? [] as $setting) {
        if (str_starts_with($setting, 'INTEGRATION_CREDENTIALS_KEY=')) {
            return false;
        }
    }

    foreach ($container['Mounts'] as $mount) {
        if ($mount['Type'] === 'volume' && ($mount['Name'] ?? '') === $credentialVolume) {
            return false;
        }

        if ($mount['Type'] !== 'bind') {
            continue;
        }

        $source = rtrim($mount['Source'], '/').'/';

        foreach ($protected as $address) {
            $prefix = rtrim($address, '/').'/';

            if (str_starts_with($prefix, $source) || str_starts_with($source, $prefix)) {
                return false;
            }
        }
    }

    return true;
}

/** @param  list<string>  $protected */
function verifyRuntimePolicy(string $configuration, array $protected, string $credentialVolume): bool
{
    $runtime = readSpec($configuration);

    if (isset($runtime['services']['credentials']) || isset($runtime['services']['updater'])) {
        return false;
    }

    foreach ($runtime['services'] as $service) {
        $mounts = [];

        foreach ($service['volumes'] ?? [] as $volume) {
            if (! is_array($volume)) {
                return false;
            }

            $mounts[] = [
                'Type' => $volume['type'],
                'Source' => $volume['source'] ?? '',
                'Name' => $runtime['volumes'][$volume['source'] ?? '']['name'] ?? '',
            ];
        }

        $environment = array_keys($service['environment'] ?? []);

        if (in_array('INTEGRATION_CREDENTIALS_KEY', $environment, true)) {
            return false;
        }

        $inspection = [
            'HostConfig' => [
                'Privileged' => $service['privileged'] ?? false,
                'NetworkMode' => $service['network_mode'] ?? '',
                'CapAdd' => $service['cap_add'] ?? [],
                'PidMode' => $service['pid'] ?? '',
                'IpcMode' => $service['ipc'] ?? '',
                'UTSMode' => $service['uts'] ?? '',
                'UsernsMode' => $service['userns_mode'] ?? '',
            ],
            'Mounts' => $mounts,
        ];

        if (! verifyBoundary(json_encode($inspection, JSON_THROW_ON_ERROR), $protected, $credentialVolume)) {
            return false;
        }
    }

    return true;
}

$action = $argv[1] ?? '';
$inputs = explode("\0", stream_get_contents(STDIN));

switch ($action) {
    case 'export':
        [$previous, $source, $target] = $inputs;
        $previous = readSpec($previous);
        $expected = addMount($previous, $source, $target);
        $onlyMounts = ['services' => ['agent-docker' => ['volumes' => $expected['services']['agent-docker']['volumes']]]];
        echo json_encode(literalValues($onlyMounts), JSON_THROW_ON_ERROR), "\n";

        break;
    case 'verify-export':
        [$previous, $proposed, $source, $target] = $inputs;
        $previous = readSpec($previous);
        $proposed = readSpec($proposed);
        exit(canonical(addMount($previous, $source, $target)) === canonical($proposed) ? 0 : 1);
    case 'release':
        $previous = readSpec($inputs[0]);
        echo json_encode(literalValues(replaceImages($previous, array_slice($inputs, 1))), JSON_THROW_ON_ERROR), "\n";

        break;
    case 'verify-release':
        $previous = readSpec($inputs[0]);
        $proposed = readSpec($inputs[1]);
        exit(canonical(replaceImages($previous, array_slice($inputs, 2))) === canonical($proposed) ? 0 : 1);
    case 'verify-mount':
        [$before, $after, $source, $destination] = $inputs;
        exit(verifyMount($before, $after, $source, $destination) ? 0 : 1);
    case 'verify-boundary':
    case 'verify-runtime-policy':
        $protected = [...array_slice($inputs, 1, 3), '/var/run/docker.sock', '/run/docker.sock'];
        $passes = $action === 'verify-boundary'
            ? verifyBoundary($inputs[0], $protected, $inputs[4])
            : verifyRuntimePolicy($inputs[0], $protected, $inputs[4]);
        exit($passes ? 0 : 1);
    default:
        exit(1);
}
