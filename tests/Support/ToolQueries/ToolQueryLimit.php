<?php

declare(strict_types=1);

namespace Tests\Support\ToolQueries;

/**
 * How many queries one call of a tool may send, in the tests of that tool.
 */
final readonly class ToolQueryLimit
{
    private const int MOST_QUERIES = 60;

    /**
     * How often a call may send the same query: more than this reads its records one at a time.
     */
    private const int MOST_ALIKE = 4;

    /**
     * The tools that send more, with the queries and the like ones each may send. A number here only goes down.
     *
     * @var array<string, array{queries: int, alike: int}>
     */
    private const array MORE = [
        'agents_dispatch' => [
            'queries' => 139,
            'alike' => 8,
        ],
        'agents_dispatch_many' => [
            'queries' => 250,
            'alike' => 16,
        ],
        'automation_drafts_run' => [
            'queries' => 94,
            'alike' => 6,
        ],
        'automations_create' => [
            'queries' => 60,
            'alike' => 6,
        ],
        'automations_run' => [
            'queries' => 84,
            'alike' => 9,
        ],
        'automations_switch' => [
            'queries' => 60,
            'alike' => 7,
        ],
        'chats_create' => [
            'queries' => 171,
            'alike' => 22,
        ],
        'folder_result' => [
            'queries' => 164,
            'alike' => 81,
        ],
        'folder_stop' => [
            'queries' => 167,
            'alike' => 82,
        ],
        'folder_write' => [
            'queries' => 60,
            'alike' => 6,
        ],
    ];

    public function __construct(private string $tool) {}

    /**
     * What is wrong with the queries of one call, a sentence for each fault.
     *
     * @param  list<string>  $queries
     * @return list<string>
     */
    public function faultsOf(array $queries): array
    {
        $faults = [];
        $most = self::MORE[$this->tool]['queries'] ?? self::MOST_QUERIES;
        $sent = count($queries);

        if ($sent > $most) {
            $faults[] = "{$this->tool} sent {$sent} queries in one call, where {$most} is the most.";
        }

        return [...$faults, ...$this->repeatsIn($queries), ...$this->locksIn($queries)];
    }

    /**
     * @param  list<string>  $queries
     * @return list<string>
     */
    private function repeatsIn(array $queries): array
    {
        $most = self::MORE[$this->tool]['alike'] ?? self::MOST_ALIKE;
        $faults = [];

        foreach (array_count_values($queries) as $query => $times) {
            if ($times > $most) {
                $faults[] = "{$this->tool} sent this query {$times} times in one call, where {$most} is the most: {$query}";
            }
        }

        return $faults;
    }

    /**
     * @param  list<string>  $queries
     * @return list<string>
     */
    private function locksIn(array $queries): array
    {
        $locking = array_filter($queries, static fn (string $query): bool => str_contains($query, ' for update'));

        return array_values(array_map(
            fn (string $query): string => "{$this->tool} locks what it reads: {$query}",
            $locking,
        ));
    }
}
