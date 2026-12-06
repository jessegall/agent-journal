<?php

declare(strict_types=1);

namespace App\Support;

use App\Bus\Contracts\Events\FactStaging;
use App\Bus\DurableSubscriberRegistry;
use App\Bus\Effects\EffectStack;
use App\Bus\EventUnit;
use App\Bus\FactCodecRegistry;
use App\Bus\PendingFactWriter;
use App\Bus\Results\ResultWork;
use App\Support\Exceptions\OverlappingTransactionOwner;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use PhpOption\Option;

/**
 * The event unit active for each database connection in this execution, with its attempt's answer work, scoped so an
 * Octane request or a queued job never sees another's; the capture asks it at each save. Laravel shares one transaction manager across connections,
 * so only one connection's owner may hold a unit at a time.
 */
final class ActiveEventUnitRegistry
{
    /**
     * @var array<string, EventUnit>
     */
    private array $units = [];

    /** @var array<string, ConnectionInterface> */
    private array $connections = [];

    /**
     * The work each open unit's attempt still owes its producers, opened and closed with the unit.
     *
     * @var array<string, ResultWork>
     */
    private array $works = [];

    public function __construct(
        private readonly FactStaging $staging,
        private readonly DurableSubscriberRegistry $subscribers,
        private readonly FactCodecRegistry $codecs,
    ) {}

    /**
     * The unit open for the connection's transaction, if an owner opened one.
     *
     * @return Option<EventUnit>
     */
    public function activeFor(ConnectionInterface $connection): Option
    {
        $name = self::nameOf($connection);

        return Option::fromValue(($this->connections[$name] ?? null) === $connection ? $this->units[$name] : null);
    }

    /**
     * Runs the work with a fresh unit open for the connection's transaction, the seam a transaction owner registers
     * through, and closes the unit however the work ends.
     *
     * @template TResult
     *
     * @param  Closure(EventUnit, ResultWork): TResult  $work  takes the unit and its attempt's answer work
     * @return TResult
     *
     * @throws OverlappingTransactionOwner when another connection's owner holds a unit open
     */
    public function within(ConnectionInterface $connection, Closure $work, EffectStack $effects): mixed
    {
        $name = self::nameOf($connection);
        $this->assertNoOverlappingOwner($name);
        $unit = $this->newUnit();
        $replies = ResultWork::of($unit, $effects);
        $this->open($name, $connection, $unit, $replies);

        try {
            return $work($unit, $replies);
        } finally {
            unset($this->units[$name], $this->works[$name], $this->connections[$name]);
        }
    }

    private function newUnit(): EventUnit
    {
        $writer = new PendingFactWriter($this->subscribers, $this->codecs);

        return new EventUnit($this->staging, $writer);
    }

    private function open(string $name, ConnectionInterface $connection, EventUnit $unit, ResultWork $replies): void
    {
        $this->connections[$name] = $connection;
        $this->units[$name] = $unit;
        $this->works[$name] = $replies;
    }

    /**
     * The answer work of the unit open for the connection's transaction, if an owner opened one.
     *
     * @return Option<ResultWork>
     */
    public function workFor(ConnectionInterface $connection): Option
    {
        $name = self::nameOf($connection);

        return Option::fromValue(($this->connections[$name] ?? null) === $connection ? $this->works[$name] : null);
    }

    /**
     * The answer work opened with this unit; none for a unit no longer open.
     *
     * @return Option<ResultWork>
     */
    public function workOf(EventUnit $unit): Option
    {
        $name = array_search($unit, $this->units, true);

        return Option::fromValue($name === false ? null : ($this->works[$name] ?? null));
    }

    private static function nameOf(ConnectionInterface $connection): string
    {
        if ($connection instanceof Connection) {
            return (string) $connection->getName();
        }

        return $connection->getDatabaseName();
    }

    private function assertNoOverlappingOwner(string $name): void
    {
        $open = array_keys($this->units);

        if ($open !== []) {
            throw OverlappingTransactionOwner::on($name, $open[0]);
        }
    }
}
