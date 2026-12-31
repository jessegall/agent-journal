<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Exceptions\TooManyRecords;
use App\Engine\Settings\Contracts\Settings;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Refuses a query that gives back more records at once than a page or a hook should ever need, so one that reads a whole
 * history fails while it is written. With the switch off such a query is written in the log, once for each place that
 * asked. A migration is left alone, as it carries every row over.
 */
#[Singleton]
final class QueryLimit
{
    /**
     * The key of the switch in the settings.
     */
    public const string SWITCH = 'engine.limits_query_records';

    /**
     * The most records one query may give back.
     */
    public const int RECORD_LIMIT = 500;

    /**
     * What is read whole, as it holds no records: which migrations ran, and the database's own list of its columns.
     */
    private const array WHOLE_LISTS = ['"migrations"', '"information_schema"'];

    /**
     * Whether migrations run, or the switch itself is being read.
     */
    private bool $isPaused = false;

    /**
     * The places in the code that are in the log already.
     *
     * @var array<string, true>
     */
    private array $loggedPlaces = [];

    public function __construct(private readonly LoggerInterface $log) {}

    /**
     * Leaves the queries of migrations alone.
     */
    public function registerOn(Dispatcher $events): void
    {
        $events->listen(MigrationsStarted::class, fn () => $this->isPaused = true);
        $events->listen(MigrationsEnded::class, fn () => $this->isPaused = false);
    }

    /**
     * Refuses the records of the query when there are too many and the switch is on; logs them when it is off.
     *
     * @param  array<array-key, mixed>  $records
     * @param  string  $query
     *
     * @throws TooManyRecords
     */
    public function check(array $records, string $query): void
    {
        $count = count($records);

        if ($count <= self::RECORD_LIMIT || $this->isPaused || Str::contains($query, self::WHOLE_LISTS)) {
            return;
        }

        $refusal = TooManyRecords::from($count, $query, QueryCaller::place());

        if ($this->isOn()) {
            throw $refusal;
        }

        $this->logOnce($refusal);
    }

    /**
     * Writes the refusal in the log, unless one of the same place is in it since this worker started.
     */
    private function logOnce(TooManyRecords $refusal): void
    {
        if (array_key_exists($refusal->place, $this->loggedPlaces)) {
            return;
        }

        $this->loggedPlaces[$refusal->place] = true;

        $this->log->warning($refusal->getMessage());
    }

    /**
     * Whether the switch is on. It is read only for a result that is too large, and its own query is not checked.
     */
    private function isOn(): bool
    {
        $this->isPaused = true;

        try {
            return Container::getInstance()->make(Settings::class)->isOn(self::SWITCH);
        } finally {
            $this->isPaused = false;
        }
    }
}
