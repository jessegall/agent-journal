<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Makes a recording of a while in which real agents worked: what each of them did and when, from the transcripts Claude
 * Code kept, and what their machine sent meanwhile, from the log of the front door. It holds what people and agents wrote,
 * so it stays with the journal it was made in and never goes into the repository.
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
     * The headers of a browser that say which values of a page it loads again.
     */
    private const string PAGE_HEADERS = 'X-Inertia';

    /**
     * @param  string  $chats  the folder with the folders of all runs
     * @param  Carbon  $from
     * @param  int  $seconds
     */
    public function __construct(
        private readonly string $chats,
        private readonly Carbon $from,
        private readonly int $seconds,
    ) {}

    /**
     * What the agents of the runs did, each with the moment it began, and what their machine sent.
     *
     * @param  array<string, string>  $actors  the actor of each run, by the id of the run
     * @param  string  $doorLog  the path of the log
     * @return array<string, mixed>
     */
    public function record(array $actors, string $doorLog): array
    {
        $agents = [];

        foreach ($actors as $runId => $actorId) {
            foreach (File::glob("{$this->chats}/{$runId}/projects/*/*.jsonl") as $transcript) {
                $agent = $this->agentOf($transcript);

                // An agent whose start was tried twice has its transcript in the folder of each run.
                if ($agent['rounds'] !== []) {
                    $agents[$actorId] = [
                        'actor' => $actorId,
                        ...$agent,
                    ];
                }
            }
        }

        return [
            'seconds' => $this->seconds,
            'agents' => array_values($agents),
            'machine' => $this->sentByMachines($doorLog),
            'pages' => $this->openedPages($doorLog),
        ];
    }

    /**
     * When the agent began and its rounds: how long it thought before each, and the tools it then used together.
     *
     * @return array{start: int, rounds: list<array<string, mixed>>}
     */
    private function agentOf(string $transcript): array
    {
        $rounds = [];
        $tools = [];
        $start = null;
        $restsSince = 0;

        foreach (File::lines($transcript) as $line) {
            $entry = json_decode($line, true);

            if (! isset($entry['timestamp'])) {
                continue;
            }

            $at = $this->momentOf($entry['timestamp']);
            $start ??= $at;

            if ($at > $this->seconds * 1000) {
                break;
            }

            if ($at < 0) {
                $restsSince = 0;

                continue;
            }

            if ($entry['type'] === 'call-started') {
                $id = $entry['toolUseId'];

                if (isset($tools[$id])) {
                    $tools[$id]['began'] = $at;
                }

                continue;
            }

            $content = $entry['message']['content'] ?? [];

            foreach (is_array($content) ? $content : [] as $block) {
                $kind = $block['type'] ?? null;

                if ($kind === 'tool_use') {
                    $message = $entry['message']['id'];

                    $rounds[$message] ??= [
                        'at' => $at,
                        'pause' => max(0, $at - max($restsSince, $start)),
                        'tools' => [],
                    ];

                    $tools[$block['id']] = [
                        'message' => $message,
                        'after' => $at - $rounds[$message]['at'],
                        'name' => $block['name'],
                        'input' => $block['input'],
                        'began' => $at,
                    ];
                }

                if ($kind === 'tool_result' && isset($tools[$block['tool_use_id']])) {
                    $tool = $tools[$block['tool_use_id']];
                    $message = $tool['message'];

                    unset($tool['message'], $tools[$block['tool_use_id']]);

                    $rounds[$message]['tools'][] = [
                        ...$tool,
                        'took' => $at - $tool['began'],
                        'failed' => $block['is_error'] ?? false,
                        'response' => $entry['toolUseResult'] ?? $block['content'],
                    ];

                    $restsSince = $at;
                }
            }
        }

        return [
            'start' => max(0, $start ?? 0),
            'rounds' => array_values(array_filter($rounds, static fn (array $round): bool => $round['tools'] !== [])),
        ];
    }

    /**
     * What the scripts on the machine sent, each with its moment; ids in an address stay as they were.
     *
     * @return list<array{at: int, method: string, path: string, length: int}>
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
            $headers = array_filter(
                $entry['request']['headers'],
                static fn (string $name): bool => Str::startsWith($name, self::PAGE_HEADERS),
                ARRAY_FILTER_USE_KEY,
            );

            if ($entry['request']['method'] === 'GET') {
                $opened[] = [
                    'at' => $at,
                    'path' => $entry['request']['uri'],
                    'headers' => array_map(static fn (array $values): string => $values[0], $headers),
                ];
            }
        }

        return $opened;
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
