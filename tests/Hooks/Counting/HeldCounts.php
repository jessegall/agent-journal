<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

/**
 * The counts of a play that a release is held to: numbers and names of kinds, and nothing of the recording.
 */
final readonly class HeldCounts
{
    /**
     * The group with the tools that answered with an error.
     */
    public const string TOOL_ERRORS = 'tool errors';

    /**
     * The group with the hooks that failed in the container of an agent.
     */
    public const string HOOK_ERRORS = 'hook errors';

    /**
     * The programs that one hook of an agent started, which stand under the name of its event.
     */
    public const string PROGRAMS = 'programs';

    /**
     * What one request, job or command took, by the name a line gives it, with the kinds of work it adds up.
     */
    public const array MEASURES = [
        'queries' => ['queries'],
        'records' => ['models loaded', 'models written'],
        'cache' => ['cache hits', 'cache misses', 'cache writes', 'cache clears'],
        'files' => ['files read', 'files written'],
        'sent out' => ['requests sent out', 'broadcasts'],
        self::PROGRAMS => [self::PROGRAMS],
    ];

    /**
     * The kinds of work of the whole play that are held.
     */
    private const array OF_ALL = [
        'queries',
        'models loaded',
        'models written',
        'rows added',
        'rows changed',
        'rows removed',
        'rows given back',
        'transactions',
        'commands',
        'commands done again',
        'cache hits',
        'cache misses',
        'cache writes',
        'cache clears',
        'requests answered',
        'jobs queued',
        'broadcasts',
        'bytes of broadcasts',
        'requests sent out',
        'files read',
        'files written',
    ];

    /**
     * What the scripts around the play counted that says more about the machine than about the journal.
     */
    private const array NOT_HELD = ['most connections waiting for a lock', 'commands done again'];

    /**
     * @param  array<string, int>  $all  what the whole play took
     * @param  array<string, array<string, float>>  $one  what one of each kind took, by measure
     * @param  array<string, int>  $errors  the answers that were errors, by their kind
     */
    public function __construct(public array $all, public array $one, public array $errors) {}

    /**
     * The held counts of what play-minute.php keeps of a play.
     *
     * @param  array<string, mixed>  $report
     */
    public static function of(array $report): self
    {
        $work = $report['work'] ?? [];
        $all = array_intersect_key($work[WorkCounts::TOTALS] ?? [], array_flip(self::OF_ALL));

        foreach ($report['counts'] ?? [] as $name => $count) {
            if (! in_array($name, self::NOT_HELD, true)) {
                // What follows a comma names an image or a program, which is added up.
                $kind = explode(',', (string) $name)[0];
                $all[$kind] = ($all[$kind] ?? 0) + (int) $count;
            }
        }

        $one = array_map(self::costOfOne(...), $work[WorkCounts::COSTS] ?? []);

        return new self($all, $one, self::errorsOf($report));
    }

    /**
     * The held counts as they stand in the file of a release.
     *
     * @param  array<string, mixed>  $kept
     */
    public static function kept(array $kept): self
    {
        return new self($kept['all'] ?? [], $kept['one'] ?? [], $kept['errors'] ?? []);
    }

    /**
     * The most of both for each number, so what differs by itself between plays is within them.
     */
    public function most(self $other): self
    {
        $most = static fn (array $one, array $two): array => array_combine(
            $names = array_keys($one + $two),
            array_map(static fn (int|string $name): int|float => max($one[$name] ?? 0, $two[$name] ?? 0), $names),
        );

        $kinds = array_keys($this->one + $other->one);

        return new self(
            $most($this->all, $other->all),
            array_combine($kinds, array_map(
                fn (string $kind): array => $most($this->one[$kind] ?? [], $other->one[$kind] ?? []),
                $kinds,
            )),
            $most($this->errors, $other->errors),
        );
    }

    /**
     * @return array{all: array<string, int>, one: array<string, array<string, float>>, errors: array<string, int>}
     */
    public function toArray(): array
    {
        return [
            'all' => $this->all,
            'one' => $this->one,
            'errors' => $this->errors,
        ];
    }

    /**
     * @param  array<string, int>  $took
     * @return array<string, float>
     */
    private static function costOfOne(array $took): array
    {
        $times = max(1, $took[WorkCounts::TIMES] ?? 1);

        return array_map(
            static fn (array $kinds): float => round(array_sum(array_map(
                static fn (string $kind): int => $took[$kind] ?? 0,
                $kinds,
            )) / $times, 1),
            self::MEASURES,
        );
    }

    /**
     * The errors the player was answered, and those the journal and the containers of the agents counted. A line that was
     * kept open is none, and a start that failed stands apart.
     *
     * @param  array<string, mixed>  $report
     * @return array<string, int>
     */
    private static function errorsOf(array $report): array
    {
        $errors = [];

        foreach ($report['refusals'] ?? [] as $refusal => $count) {
            if (! str_ends_with($refusal, ': kept open') && ! str_starts_with($refusal, 'start ')) {
                $errors[(string) preg_replace('/ {2,}/', ' ', $refusal)] = $count;
            }
        }

        foreach ([self::TOOL_ERRORS, self::HOOK_ERRORS] as $group) {
            foreach ($report['work'][$group] ?? [] as $name => $count) {
                $errors["{$group}: {$name}"] = $count;
            }
        }

        return $errors;
    }
}
