<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Makes a recording of a while in which real agents worked: every hook of each of them in its order, as the journal keeps
 * it for each driver and wherever the agent runs, and what their machine and the open pages sent meanwhile, from the log of
 * the front door. It holds what people and agents wrote, so it never goes into the repository.
 */
final class MinuteRecorder
{
    /**
     * What a machine sends by itself while agents work on it; the rest of the log comes from what the agents do.
     */
    private const array MACHINE_PATHS = [
        '/hooks/journal/',
        '/projects/bundles/work',
        '/terminal/sessions/',
        '/up',
    ];

    /**
     * The headers of a browser that say which values of a page it loads again, and how far it has them.
     */
    private const array PAGE_HEADERS = ['X-Inertia', 'Journal-'];

    /**
     * The headers of a machine that say what it has and takes, which decide what the journal does for it.
     */
    private const array MACHINE_HEADERS = ['Journal-'];

    public function __construct(private readonly Carbon $from, private readonly int $seconds) {}

    /**
     * What the agents did, and what their machine and the open pages sent.
     *
     * @param  list<array{actor: string, driver: string, hooks: list<array<string, mixed>>}>  $agents
     * @param  string  $doorLog  the path of the log
     * @return array<string, mixed>
     */
    public function record(array $agents, string $doorLog): array
    {
        return [
            'seconds' => $this->seconds,
            'agents' => $agents,
            'machine' => $this->sentByMachines($doorLog),
            'pages' => $this->openedPages($doorLog),
        ];
    }

    /**
     * What the scripts on the machine sent, each with its moment; ids in an address stay as they were.
     *
     * @return list<array{at: int, method: string, path: string, length: int, headers: array<string, string>}>
     */
    private function sentByMachines(string $doorLog): array
    {
        $sent = [];

        foreach ($this->requestsIn($doorLog, self::MACHINE_PATHS) as [$at, $entry]) {
            $sent[] = [
                'at' => $at,
                'method' => $entry['request']['method'],
                'path' => $entry['request']['uri'],
                'length' => $entry['bytes_read'],
                'headers' => $this->headersOf($entry, self::MACHINE_HEADERS),
            ];
        }

        return $sent;
    }

    /**
     * What the browser of the user loaded of the chats that were open, each with its moment and the values it asked for.
     *
     * @return list<array{at: int, path: string, headers: array<string, string>}>
     */
    private function openedPages(string $doorLog): array
    {
        $opened = [];

        foreach ($this->requestsIn($doorLog, ['/chats/']) as [$at, $entry]) {
            if ($entry['request']['method'] === 'GET') {
                $opened[] = [
                    'at' => $at,
                    'path' => $entry['request']['uri'],
                    'headers' => $this->headersOf($entry, self::PAGE_HEADERS),
                ];
            }
        }

        return $opened;
    }

    /**
     * The headers of the request whose name begins so; none of them holds a key, which the log leaves out.
     *
     * @param  array<string, mixed>  $entry
     * @param  list<string>  $beginnings
     * @return array<string, string>
     */
    private function headersOf(array $entry, array $beginnings): array
    {
        $named = array_filter(
            $entry['request']['headers'],
            static fn (string $name): bool => Str::startsWith($name, $beginnings),
            ARRAY_FILTER_USE_KEY,
        );

        return array_map(static fn (array $values): string => $values[0], $named);
    }

    /**
     * The requests within the recording whose address starts with one of these, each after the moment it was sent.
     *
     * @param  string  $doorLog
     * @param  list<string>  $paths
     * @return iterable<array{int, array<string, mixed>}>
     */
    private function requestsIn(string $doorLog, array $paths): iterable
    {
        foreach (File::lines($doorLog) as $line) {
            $entry = json_decode('{"request"'.Str::after($line, '{"request"'), true);

            if (! is_array($entry) || ! Str::startsWith($entry['request']['uri'], $paths)) {
                continue;
            }

            // The log writes a request once it is answered.
            $at = $this->momentOf(str_replace('/', '-', substr($line, 0, 23)).'Z') - (int) ($entry['duration'] * 1000);

            if ($at >= 0 && $at < $this->seconds * 1000) {
                yield [$at, $entry];
            }
        }
    }

    /**
     * The milliseconds from the begin of the recording.
     */
    private function momentOf(string $timestamp): int
    {
        return (int) $this->from->diffInMilliseconds(Carbon::parse($timestamp), false);
    }
}
