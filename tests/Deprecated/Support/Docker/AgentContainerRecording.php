<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Docker;

use App\Engine\Docker\Dtos\ContainerStart;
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

    /**
     * The seconds each stop gave the container's process to end, in order.
     *
     * @var list<int>
     */
    public array $stopGraceSeconds = [];

    /**
     * Whether Docker's socket answers; while it does not, every request fails to connect.
     */
    public bool $isReachable = true;

    private string $state = 'missing';

    /** @var array<string, mixed> */
    private array $createRequest = [];

    public function __construct(
        private readonly bool $hasMountReport = true,
        private readonly Closure|null $beforeStart = null,
    ) {}

    public function install(): void
    {
        Http::fake($this->reply(...));
    }

    public function existing(ContainerStart $start): void
    {
        $described = $start->described();
        $this->createRequest = [
            'Labels' => $described->labels,
            'Image' => $start->image,
            'Cmd' => $start->command,
            'WorkingDir' => $start->workingFolder,
            'HostConfig' => ['Mounts' => []],
        ];
        $this->state = 'created';
    }

    private function reply(Request $request): mixed
    {
        $path = parse_url($request->url(), PHP_URL_PATH);

        if (! $this->isReachable) {
            return Http::failedConnection();
        }

        return match (true) {
            $path === '/info' => $this->response('daemon'),
            $path === '/build' => $this->response('build'),
            $path === '/containers/create' => $this->created($request),
            $path === '/containers/json' => $this->inventory(),
            is_string($path) && str_ends_with($path, '/json') => $this->inspection(),
            is_string($path) && str_ends_with($path, '/start') => $this->started(),
            is_string($path) && str_ends_with($path, '/stop') => $this->stopped($request),
            $request->method() === 'DELETE' && $path === '/containers/'.self::CONTAINER => $this->removed(),
            default => throw new LogicException($request->url()),
        };
    }

    private function created(Request $request): mixed
    {
        $this->creates++;
        $this->createRequest = $request->data();
        $this->state = 'created';

        return $this->response('create');
    }

    private function inspection(): mixed
    {
        if ($this->state === 'missing') {
            return $this->response('missing');
        }

        $record = self::record($this->state);
        $body = json_decode($record['body'], true, flags: JSON_THROW_ON_ERROR);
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
        $record = self::record('list');
        $list = json_decode($record['body'], true, flags: JSON_THROW_ON_ERROR);
        $list[0]['Labels'] = $this->createRequest['Labels'];
        $list[0]['State'] = $this->state;

        return Http::response($this->state === 'missing' ? [] : $list, $record['status']);
    }

    private function started(): mixed
    {
        $this->starts++;
        $this->state = 'running';

        if ($this->beforeStart !== null) {
            ($this->beforeStart)();
        }

        return $this->response('start');
    }

    private function stopped(Request $request): mixed
    {
        $this->stops++;
        $this->stopGraceSeconds[] = self::graceSecondsOf($request);
        $this->state = 'exited';

        return $this->response('stop');
    }

    private static function graceSecondsOf(Request $request): int
    {
        $query = (string) parse_url($request->url(), PHP_URL_QUERY);
        $values = [];
        parse_str($query, $values);

        return (int) ($values['t'] ?? 0);
    }

    private function removed(): mixed
    {
        $this->removals++;
        $this->state = 'missing';

        return $this->response('remove');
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
        return File::get(base_path("tests/Deprecated/Fixtures/Docker/agent-container/{$name}.json"));
    }
}
