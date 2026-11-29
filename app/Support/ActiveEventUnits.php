<?php

declare(strict_types=1);

namespace App\Support;

use App\Bus\Answers\AnswerWork;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\EventUnit;
use App\Exceptions\OverlappingTransactionOwner;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use PhpOption\Option;

/**
 * The event unit active for each database connection in this execution, with its attempt's answer work, scoped so an
 * Octane request or a queued job never sees another's; the capture asks it at each save. Laravel shares one transaction manager across connections,
 * so only one connection's owner may hold a unit at a time.
 */
final class ActiveEventUnits
{
    /**
     * @var array<string, EventUnit>
     */
    private array $units = [];

    /**
     * The work each open unit's attempt still owes its producers, opened and closed with the unit.
     *
     * @var array<string, AnswerWork>
     */
    private array $works = [];

    public function __construct(private readonly FactStaging $staging) {}

    /**
     * The unit open for the connection's transaction, if an owner opened one.
     *
     * @return Option<EventUnit>
     */
    public function activeFor(ConnectionInterface $connection): Option
    {
        return Option::fromValue($this->units[self::nameOf($connection)] ?? null);
    }

    /**
     * Opens a fresh unit for the connection's transaction: the seam a transaction owner registers through.
     */
    public function open(ConnectionInterface $connection): EventUnit
    {
        $name = self::nameOf($connection);
        $open = array_keys($this->units);

        if ($open !== [] && $open !== [$name]) {
            throw OverlappingTransactionOwner::on($name, $open[0]);
        }

        $unit = new EventUnit($this->staging);
        $this->works[$name] = AnswerWork::of($unit);

        return $this->units[$name] = $unit;
    }

    /**
     * The answer work of the unit open for the connection's transaction, if an owner opened one.
     *
     * @return Option<AnswerWork>
     */
    public function workFor(ConnectionInterface $connection): Option
    {
        return Option::fromValue($this->works[self::nameOf($connection)] ?? null);
    }

    /**
     * The answer work opened with this unit; none for a unit no longer open.
     *
     * @return Option<AnswerWork>
     */
    public function workOf(EventUnit $unit): Option
    {
        $name = array_search($unit, $this->units, true);

        return Option::fromValue($name === false ? null : ($this->works[$name] ?? null));
    }

    public function close(ConnectionInterface $connection): void
    {
        $name = self::nameOf($connection);
        unset($this->units[$name], $this->works[$name]);
    }

    private static function nameOf(ConnectionInterface $connection): string
    {
        if ($connection instanceof Connection) {
            return (string) $connection->getName();
        }

        return $connection->getDatabaseName();
    }
}
