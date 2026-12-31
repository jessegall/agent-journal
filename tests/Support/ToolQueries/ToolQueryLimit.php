<?php

declare(strict_types=1);

namespace Tests\Support\ToolQueries;

use App\Engine\Reflection\Reflector;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\JournalTool;

/**
 * How many queries one call of a tool may send, in the tests of that tool.
 */
final readonly class ToolQueryLimit
{
    private const int MOST_QUERIES = 60;

    private string $name;

    private MostQueries $most;

    public function __construct(JournalTool $tool)
    {
        $this->name = $tool->name();

        $this->most = Reflector::of($tool)->findAttribute(MostQueries::class)
            ->getOrCall(static fn (): MostQueries => new MostQueries(self::MOST_QUERIES, 'what every tool may send'));
    }

    /**
     * What is wrong with the queries of one call, a sentence for each fault.
     *
     * @param  list<string>  $sent  those the database got
     * @param  list<string>  $asked  the same, and those that were answered from memory
     * @return list<string>
     */
    public function faultsOf(array $sent, array $asked): array
    {
        $faults = [];
        $most = $this->most->queries;
        $count = count($sent);

        if ($count > $most) {
            $faults[] = "{$this->name} sent {$count} queries in one call, where {$most} is the most.";
        }

        return [...$faults, ...$this->repeatsIn($asked), ...$this->locksIn($sent)];
    }

    /**
     * @param  list<string>  $queries
     * @return list<string>
     */
    private function repeatsIn(array $queries): array
    {
        $most = $this->most->alike;
        $faults = [];

        foreach (array_count_values($queries) as $query => $times) {
            if ($times > $most) {
                $faults[] = "{$this->name} asked this {$times} times in one call, where {$most} is the most: {$query}";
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
            fn (string $query): string => "{$this->name} locks what it reads: {$query}",
            $locking,
        ));
    }
}
