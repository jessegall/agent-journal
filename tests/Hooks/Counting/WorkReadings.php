<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use Illuminate\Support\Str;

/**
 * What the database, the cache, the containers and the machine did between two readings of read-work.sh, by group and name.
 */
final readonly class WorkReadings
{
    /**
     * The group with how many records each table got, or lost.
     */
    public const string RECORDS = 'records in each table';

    /**
     * What Redis counts of itself, by the name it has there.
     */
    private const array OF_CACHE = [
        'total_commands_processed' => 'commands of Redis',
        'total_net_input_bytes' => 'bytes sent to Redis',
        'total_net_output_bytes' => 'bytes read from Redis',
        'expired_keys' => 'keys of Redis that expired',
        'evicted_keys' => 'keys Redis had no room for',
    ];

    /**
     * What the kernel counts of the disk for a container, by the name it has there.
     */
    private const array OF_DISK = [
        'rbytes' => 'bytes read from disk',
        'wbytes' => 'bytes written to disk',
        'rios' => 'reads of the disk',
        'wios' => 'writes to the disk',
    ];

    /**
     * What the kernel counts for each program, of files, pipes and connections alike.
     */
    private const array OF_PROGRAMS = [
        'rchar' => 'bytes programs read',
        'wchar' => 'bytes programs wrote',
        'syscr' => 'reads of programs',
        'syscw' => 'writes of programs',
    ];

    /**
     * What is no sum but the most there was at once.
     */
    private const array PEAKS = [
        'memory.peak' => 'bytes of memory at most',
        'pids.peak' => 'programs at once at most',
    ];

    /**
     * The service that shares the network of another, which counts it already.
     */
    private const string WITHOUT_NETWORK = 'signals';

    /**
     * The command the counting itself sends to Redis.
     */
    private const string OF_COUNTING = 'cmdstat_hincrby';

    /**
     * @param  string  $before  the folder of the reading before the play
     * @param  string  $after  the folder of the reading after it
     */
    public function __construct(private string $before, private string $after) {}

    /**
     * All work of the play: what is read here, and what the programs of the journal counted themselves.
     *
     * @param  array<string, int>  $counted  what stands in Redis, by the fields of WorkCounts
     * @return array<string, array<string, int|array<string, int>>>
     */
    public function workWith(array $counted): array
    {
        return array_replace_recursive(self::grouped($counted), $this->work());
    }

    /**
     * The counts of the programs by group and name.
     *
     * @param  array<string, int>  $counted  what stands in Redis, by the fields of WorkCounts
     * @return array<string, array<string, int|array<string, int>>>
     */
    public static function grouped(array $counted): array
    {
        $work = [];

        foreach ($counted as $field => $count) {
            $places = explode(WorkCounts::SEPARATOR, $field);

            if (count($places) === 3) {
                $work[$places[0]][$places[1]][$places[2]] = $count;
            } else {
                $work[$places[0]][$places[1]] = $count;
            }
        }

        return $work;
    }

    /**
     * How much more there was of everything after the play.
     *
     * @return array<string, array<string, int>>
     */
    private function work(): array
    {
        $before = $this->countsIn($this->before);
        $after = $this->countsIn($this->after);
        $work = [];

        foreach ($after as $group => $counts) {
            foreach ($counts as $name => $count) {
                $more = $count - ($before[$group][$name] ?? 0);

                $work[$group][$name] = match (true) {
                    in_array($group, self::PEAKS, true) => $count,
                    $group === self::RECORDS => $more,
                    // A container that was made anew counts from nothing again.
                    default => max(0, $more),
                };
            }

            $work[$group] = array_filter($work[$group]);
        }

        return array_filter($work);
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function countsIn(string $folder): array
    {
        return array_merge_recursive(
            self::databaseCounts(self::textOf("{$folder}/database.json")),
            self::cacheCounts(self::textOf("{$folder}/cache.txt")),
            self::containerCounts(self::textOf("{$folder}/containers.txt")),
        );
    }

    private static function textOf(string $file): string
    {
        return (string) file_get_contents($file);
    }

    /**
     * @return array<string, array<string, int>>
     */
    private static function databaseCounts(string $text): array
    {
        $read = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        $counts = [
            WorkCounts::TOTALS => $read['totals'],
            self::RECORDS => $read['records'],
        ];

        foreach ($read['tables'] as $table => $ofTable) {
            foreach ($ofTable as $kind => $count) {
                $counts["{$kind}, by table"][$table] = (int) $count;
            }
        }

        foreach ($read['queries'] ?? [] as $query) {
            $text = self::shortQuery($query['text']);

            foreach (['times' => 'queries sent most', 'rows' => 'rows given back', 'pages' => 'pages read by a query'] as $kind => $group) {
                $counts[$group][$text] = ($counts[$group][$text] ?? 0) + (int) $query[$kind];
            }
        }

        $counts[WorkCounts::TOTALS]['rows given back'] = array_sum($counts['rows given back'] ?? []);

        return $counts;
    }

    /**
     * The query on one line, where a list of any length is the same list.
     */
    private static function shortQuery(string $text): string
    {
        return Str::of($text)->replaceMatches('/\$\d+(?:\s*,\s*\$\d+)+/', '$…')->squish()->toString();
    }

    /**
     * @return array<string, array<string, int>>
     */
    private static function cacheCounts(string $text): array
    {
        $counts = [];

        foreach (preg_split('/\R/', $text) as $line) {
            [$name, $value] = [...explode(':', $line, 2), ''];

            if (isset(self::OF_CACHE[$name])) {
                $counts[WorkCounts::TOTALS][self::OF_CACHE[$name]] = (int) $value;
            }

            if (str_starts_with($name, 'cmdstat_') && $name !== self::OF_COUNTING) {
                $command = Str::chopStart($name, 'cmdstat_');

                $counts['commands of Redis, by name'][$command] = (int) Str::between($value, 'calls=', ',');
            }
        }

        return $counts;
    }

    /**
     * What each service did, all containers of it together.
     *
     * @return array<string, array<string, int>>
     */
    private static function containerCounts(string $text): array
    {
        $counts = [];
        $service = '';

        foreach (preg_split('/\R/', $text) as $line) {
            $words = preg_split('/[\s:]+/', trim($line));

            if ($words[0] === '==') {
                $service = $words[1];

                continue;
            }

            foreach (self::countsOfLine($words) as $kind => $count) {
                if ($kind === 'programs started on the machine') {
                    $counts[WorkCounts::TOTALS][$kind] ??= $count;

                    continue;
                }

                if ($service === self::WITHOUT_NETWORK && str_contains($kind, 'network')) {
                    continue;
                }

                $counts[$kind][$service] = ($counts[$kind][$service] ?? 0) + $count;
            }
        }

        return $counts;
    }

    /**
     * What one line of the kernel says, by its kind; nothing for one that counts no work.
     *
     * @param  non-empty-list<string>  $words
     * @return array<string, int>
     */
    private static function countsOfLine(array $words): array
    {
        [$name, $value] = [...$words, ''];

        if ($name === 'usage_usec') {
            return ['milliseconds of processor' => intdiv((int) $value, 1000)];
        }

        if ($name === 'processes') {
            return ['programs started on the machine' => (int) $value];
        }

        if (str_starts_with($name, 'eth')) {
            return [
                'bytes received over the network' => (int) $value,
                'bytes sent over the network' => (int) $words[9],
            ];
        }

        $kind = (self::OF_PROGRAMS + self::PEAKS)[$name] ?? null;

        if ($kind !== null) {
            return [$kind => (int) $value];
        }

        $counts = [];

        foreach ($words as $word) {
            [$ofDisk, $count] = [...explode('=', $word, 2), ''];

            if (isset(self::OF_DISK[$ofDisk])) {
                $counts[self::OF_DISK[$ofDisk]] = (int) $count;
            }
        }

        return $counts;
    }
}
