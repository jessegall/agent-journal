<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Bus\Contracts\Events\FactStaging;
use App\Deprecated\Bus\DurableSubscriberRegistry;
use App\Deprecated\Bus\EventUnit;
use App\Deprecated\Bus\FactCodecRegistry;
use App\Deprecated\Bus\PendingFactWriter;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\Support\Exceptions\OverlappingTransactionOwner;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use PhpOption\Option;

/**
 * The event unit active for each database connection in this execution, with its attempt's answer work, scoped so an
 * Octane request or a queued job never sees another's; the capture asks it at each save. Laravel shares one transaction manager across connections,
 * so only one connection's owner may hold a unit at a time.
 *
 * @deprecated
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

    /**
     * The connections whose unit's transaction committed while its owner still runs the work that follows the commit.
     *
     * @var array<string, true>
     */
    private array $committed = [];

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
     * @throws OverlappingTransactionOwner when an owner holds a unit open whose transaction has not committed
     */
    public function within(ConnectionInterface $connection, Closure $work): mixed
    {
        $name = self::nameOf($connection);
        $outer = $this->previousRegistration($name);
        $unit = $this->newUnit();
        $replies = ResultWork::of($unit);
        $this->open($name, $connection, $unit, $replies);

        try {
            return $work($unit, $replies);
        } finally {
            $this->close($name, $outer);
        }
    }

    /**
     * Marks the connection's unit as committed: work that runs after the commit may open an owner of its own.
     */
    public function markCommitted(ConnectionInterface $connection): void
    {
        $name = self::nameOf($connection);

        if ($this->hasActiveUnit($name)) {
            $this->committed[$name] = true;
        }
    }

    /**
     * The committed unit registered under the name with its connection and work, which an owner opened after that
     * commit puts back when it ends; none when no unit is registered.
     *
     * @return Option<array{ConnectionInterface, EventUnit, ResultWork}>
     */
    private function registrationOf(string $name): Option
    {
        if (! $this->hasUnit($name)) {
            return Option::fromValue(null);
        }

        return Option::fromValue([$this->connections[$name], $this->units[$name], $this->works[$name]]);
    }

    /**
     * Closes the unit under the name and puts back the committed one it was opened after.
     *
     * @param  Option<array{ConnectionInterface, EventUnit, ResultWork}>  $outer
     */
    private function close(string $name, Option $outer): void
    {
        unset($this->units[$name], $this->works[$name], $this->connections[$name], $this->committed[$name]);

        foreach ($outer as [$connection, $unit, $replies]) {
            $this->open($name, $connection, $unit, $replies);
            $this->committed[$name] = true;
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
        unset($this->committed[$name]);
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
        if (self::isConnection($connection)) {
            return (string) $connection->getName();
        }

        return $connection->getDatabaseName();
    }

    private function assertNoOverlappingOwner(string $name): void
    {
        $open = array_keys(array_diff_key($this->units, $this->committed));

        if ($this->hasOpenEntries($open)) {
            throw OverlappingTransactionOwner::on($name, $open[0]);
        }
    }

    /** @return Option<array{ConnectionInterface, EventUnit, ResultWork}> */
    private function previousRegistration(string $name): Option
    {
        $this->assertNoOverlappingOwner($name);

        return $this->registrationOf($name);
    }

    /** @phpstan-assert-if-true Connection $connection */
    private static function isConnection(ConnectionInterface $connection): bool
    {
        return $connection instanceof Connection;
    }

    /** @phpstan-assert-if-true !array{} $open */
    private function hasOpenEntries(mixed $open): bool
    {
        return $open !== [];
    }

    private function hasActiveUnit(string $name): bool
    {
        return isset($this->units[$name]);
    }

    private function hasUnit(string $name): bool
    {
        return isset($this->units[$name]);
    }
}
