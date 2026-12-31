<?php

declare(strict_types=1);

namespace Tests\Support\ToolQueries;

use App\Engine\Domains\Events\QueryRemembered;
use App\Mcp\JournalTool;
use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

/**
 * The queries the calls of a tool send in one test, held against what the tool may send. One that is answered from
 * memory is not sent, but it is asked, so a tool that asks the same over and over does not hide it.
 */
final class SentQueries
{
    private bool $isCalling = false;

    /**
     * @var list<string>
     */
    private array $sent = [];

    /**
     * @var list<string>
     */
    private array $asked = [];

    /**
     * @var list<string>
     */
    private array $faults = [];

    /**
     * Where each query was asked, by the query.
     *
     * @var array<string, list<string>>
     */
    private array $places = [];

    public function __construct(Dispatcher $events)
    {
        $events->listen(QueryExecuted::class, $this->takeSent(...));
        $events->listen(QueryRemembered::class, $this->takeRemembered(...));
    }

    /**
     * Makes the call and gives its answer back.
     *
     * @template TAnswer
     *
     * @param  JournalTool  $tool
     * @param  Closure(): TAnswer  $call
     * @return TAnswer
     */
    public function during(JournalTool $tool, Closure $call): mixed
    {
        $this->isCalling = true;
        $this->sent = [];
        $this->asked = [];
        $this->places = [];

        try {
            return $call();
        } finally {
            $this->isCalling = false;

            $faults = new ToolQueryLimit($tool)->faultsOf($this->sent, $this->asked);

            $this->faults = [...$this->faults, ...array_map($this->withPlaces(...), $faults)];
        }
    }

    /**
     * @return list<string>
     */
    public function faults(): array
    {
        return $this->faults;
    }

    /**
     * @param  QueryExecuted  $query
     * @return void
     */
    private function takeSent(QueryExecuted $query): void
    {
        if ($this->isCalling) {
            $this->sent[] = self::withoutLists($query->sql);

            $this->noteAsked($query->sql);
        }
    }

    /**
     * @param  QueryRemembered  $query
     * @return void
     */
    private function takeRemembered(QueryRemembered $query): void
    {
        if ($this->isCalling) {
            $this->noteAsked($query->sql);
        }
    }

    /**
     * @param  string  $sql
     * @return void
     */
    private function noteAsked(string $sql): void
    {
        $query = self::withoutLists($sql);

        $this->asked[] = $query;

        $this->places[$query][] = self::placeOfCaller();
    }

    /**
     * The fault with the places its query was asked at, one on each line.
     */
    private function withPlaces(string $fault): string
    {
        foreach ($this->places as $query => $places) {
            if (str_ends_with($fault, ": {$query}")) {
                return $fault."\n  ".implode("\n  ", $places);
            }
        }

        return $fault;
    }

    /**
     * The five nearest places in a domain or in the engine outside its query builder that led to the query.
     */
    private static function placeOfCaller(): string
    {
        $found = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $file = Str::after($frame['file'] ?? '', base_path().'/');

            if (Str::startsWith($file, ['app/', 'domain/']) && ! Str::contains($file, [
                'ModelQuery',
                'LimitedConnection',
            ])) {
                $found[] = $file.':'.($frame['line'] ?? 0);
            }
        }

        return implode(' < ', array_slice($found, 0, 5));
    }

    /**
     * The query with each list as short as can be: one with a single value and one with ten are the same query.
     */
    private static function withoutLists(string $sql): string
    {
        return Str::replaceMatches('/\?(?:, \?)+/', '?', $sql);
    }
}
