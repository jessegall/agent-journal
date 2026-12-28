<?php

declare(strict_types=1);

namespace Tests\Support\ToolQueries;

use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

/**
 * The queries the calls of a tool send in one test, held against what the tool may send.
 */
final class SentQueries
{
    private bool $isCalling = false;

    /**
     * @var list<string>
     */
    private array $queries = [];

    /**
     * @var list<string>
     */
    private array $faults = [];

    public function __construct(Dispatcher $events)
    {
        $events->listen(QueryExecuted::class, $this->take(...));
    }

    /**
     * Makes the call and gives its answer back.
     *
     * @template TAnswer
     *
     * @param  string  $tool
     * @param  Closure(): TAnswer  $call
     * @return TAnswer
     */
    public function during(string $tool, Closure $call): mixed
    {
        $this->isCalling = true;
        $this->queries = [];

        try {
            return $call();
        } finally {
            $this->isCalling = false;
            $this->faults = [...$this->faults, ...new ToolQueryLimit($tool)->faultsOf($this->queries)];
        }
    }

    /**
     * @return list<string>
     */
    public function faults(): array
    {
        return $this->faults;
    }

    private function take(QueryExecuted $query): void
    {
        if ($this->isCalling) {
            // A list of one value and a list of ten are the same query.
            $this->queries[] = Str::replaceMatches('/\?(?:, \?)+/', '?', $query->sql);
        }
    }
}
