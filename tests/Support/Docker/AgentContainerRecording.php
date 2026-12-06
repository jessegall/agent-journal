<?php

declare(strict_types=1);

namespace Tests\Support\Docker;

use App\Docker\Data\ContainerConfig;
use App\Docker\Dtos\ContainerStart;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use LogicException;

final class AgentContainerRecording
{
    public const string CONTAINER = 'recorded-container-id';

    public const string INSTALLATION = '1c26762a-ca48-4225-a551-382bbe8918c8';

    public const string DAEMON = 'recorded-docker-daemon';

    /** Docker reports an empty working folder for a container created without one. */
    private const string UNSET_WORKING_FOLDER = '';

    public int $creates = 0;

    public int $starts = 0;

    public int $removals = 0;

    public int $stops = 0;

    private string $state = 'missing';

    private string|null $containerName = null;

    private string|null $startedAt = null;

    /** @var array<string, mixed> */
    private array $createRequest = [];

    public function __construct(
        private readonly bool $hasMountReport = true,
        private readonly Closure|null $beforeStart = null,
        public readonly string $containerId = self::CONTAINER,
        private readonly Closure|null $beforeInspection = null,
        private readonly Closure|null $afterCreate = null,
        private readonly Closure|null $beforeBuild = null,
        private readonly Closure|null $logRecording = null,
    ) {}

    public function install(): void
    {
        Http::fake($this->replay(...));
    }

    public function existing(ContainerStart $start): void
    {
        $config = ContainerConfig::fromStart($start->described())->toArray();
        $config['Labels'] = (array) $config['Labels'];
        $this->containerName = $start->name;
        $this->createRequest = $config;
        $this->state = 'created';
    }

    public function exit(): void
    {
        $this->state = 'exited';
    }

    public function exitCleanly(): void
    {
        $this->state = 'clean-exit';
    }

    public function hasName(string $name): bool
    {
        return $this->state !== 'missing' && $this->containerName === $name;
    }

    public function replay(Request $request): mixed
    {
        $path = parse_url($request->url(), PHP_URL_PATH);

        return match (true) {
            $path === '/info' => $this->response('daemon'),
            $path === '/build' => $this->built(),
            $path === '/containers/create' => $this->created($request),
            $path === '/containers/json' => $this->inventory(),
            is_string($path) && str_ends_with($path, '/logs') => $this->logs(),
            is_string($path) && str_ends_with($path, '/json') => $this->inspection(),
            is_string($path) && str_ends_with($path, '/start') => $this->started(),
            is_string($path) && str_ends_with($path, '/stop') => $this->stopped(),
            $request->method() === 'DELETE' && $path === '/containers/'.$this->containerId => $this->removed(),
            default => throw new LogicException($request->url()),
        };
    }

    private function created(Request $request): mixed
    {
        $this->creates++;
        $query = (string) parse_url($request->url(), PHP_URL_QUERY);
        parse_str($query, $parameters);
        $name = $parameters['name'] ?? null;
        $this->containerName = is_string($name) ? $name : null;
        $this->createRequest = $request->data();
        $this->state = 'created';

        if ($this->afterCreate !== null) {
            ($this->afterCreate)($request);
        }

        $record = self::record('create');
        $body = json_decode($record['body'], true, flags: JSON_THROW_ON_ERROR);
        $body['Id'] = $this->containerId;

        return Http::response($body, $record['status']);
    }

    private function inspection(): mixed
    {
        if ($this->beforeInspection !== null) {
            ($this->beforeInspection)();
        }

        if ($this->state === 'missing') {
            return $this->response('missing');
        }

        $record = self::record($this->state);
        $body = json_decode($record['body'], true, flags: JSON_THROW_ON_ERROR);
        $body['Id'] = $this->containerId;

        if ($this->startedAt !== null) {
            $body['State']['StartedAt'] = $this->startedAt;
        }

        $body['Config']['Labels'] = $this->createRequest['Labels'];
        $body['Config']['Image'] = $this->createRequest['Image'];
        $body['Config']['Cmd'] = $this->createRequest['Cmd'];
        $body['Config']['WorkingDir'] = $this->createRequest['WorkingDir'] ?? self::UNSET_WORKING_FOLDER;

        if ($this->hasMountReport) {
            $body['Mounts'] = array_map($this->recordedMount(...), $this->createRequest['HostConfig']['Mounts']);
        }

        return Http::response($body, $record['status']);
    }

    /**
     * @param  array<string, mixed>  $mount
     * @return array<string, mixed>
     */
    private function recordedMount(array $mount): array
    {
        $templates = json_decode(self::contents('mounts'), true, flags: JSON_THROW_ON_ERROR);
        $type = $mount['Type'];
        $template = array_find($templates, fn (array $candidate) => $candidate['Type'] === $type);

        if ($template === null) {
            throw new LogicException($type);
        }

        $template['Destination'] = $mount['Target'];
        $template['RW'] = ! $mount['ReadOnly'];

        if ($type === 'volume') {
            $template['Name'] = $mount['Source'];
        } else {
            $template['Source'] = $mount['Source'];
        }

        return $template;
    }

    private function inventory(): mixed
    {
        $summary = $this->summary();
        $record = self::record('list');

        return Http::response($summary === null ? [] : [$summary], $record['status']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function summary(): array|null
    {
        if ($this->state === 'missing') {
            return null;
        }

        $record = self::record('list');
        $list = json_decode($record['body'], true, flags: JSON_THROW_ON_ERROR);
        $summary = $list[0];
        $summary['Id'] = $this->containerId;
        $summary['Labels'] = $this->createRequest['Labels'];
        $summary['State'] = $this->state;

        return $summary;
    }

    private function built(): mixed
    {
        if ($this->beforeBuild !== null) {
            ($this->beforeBuild)();
        }

        return $this->response('build');
    }

    private function started(): mixed
    {
        $this->starts++;
        $this->state = 'running';
        $this->startedAt = CarbonImmutable::now()->utc()->toISOString();

        if ($this->beforeStart !== null) {
            ($this->beforeStart)();
        }

        return $this->response('start');
    }

    private function stopped(): mixed
    {
        $this->stops++;
        $this->state = 'exited';

        return $this->response('stop');
    }

    private function removed(): mixed
    {
        $this->removals++;
        $this->state = 'missing';
        $this->startedAt = null;

        return $this->response('remove');
    }

    private function logs(): mixed
    {
        if ($this->logRecording !== null) {
            return Http::response(($this->logRecording)());
        }

        $body = File::get(base_path('tests/Fixtures/Docker/container-logs.bin'));

        return Http::response($body);
    }

    private function response(string $name): mixed
    {
        $record = self::record($name);

        return Http::response($record['body'], $record['status']);
    }

    /** @return array{status: int, body: string} */
    private static function record(string $name): array
    {
        return json_decode(self::contents($name), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function contents(string $name): string
    {
        return File::get(base_path("tests/Fixtures/Docker/agent-container/{$name}.json"));
    }
}
