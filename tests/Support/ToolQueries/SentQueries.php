<?php

declare(strict_types=1);

namespace Tests\Support\ToolQueries;

use App\Engine\Domains\Events\QueryRemembered;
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
     * @param  string  $tool
     * @param  Closure(): TAnswer  $call
     * @return TAnswer
     */
    public function during(string $tool, Closure $call): mixed
    {
        $this->isCalling = true;
        $this->sent = [];
        $this->asked = [];

        try {
            return $call();
        } finally {
            $this->isCalling = false;
            $this->faults = [...$this->faults, ...new ToolQueryLimit($tool)->faultsOf($this->sent, $this->asked)];
        }
    }

    /**
     * @return list<string>
     */
    public function faults(): array
    {
        return $this->faults;
    }

    private function takeSent(QueryExecuted $query): void
    {
        if ($this->isCalling) {
            $this->sent[] = self::withoutLists($query->sql);

            $this->asked[] = self::withoutLists($query->sql);
        }
    }

    private function takeRemembered(QueryRemembered $query): void
    {
        if ($this->isCalling) {
            $this->asked[] = self::withoutLists($query->sql);
        }
    }

    /**
     * The query with each list as short as can be: one with a single value and one with ten are the same query.
     */
    private static function withoutLists(string $sql): string
    {
        return Str::replaceMatches('/\?(?:, \?)+/', '?', $sql);
    }
}
