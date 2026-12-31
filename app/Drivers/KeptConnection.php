<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\KeptDriverData;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Override;

/**
 * The line connection of one turn to a driver that is held open in its agent's container. Letting go of it leaves the
 * driver open for the agent's next turn; closing it ends the driver.
 */
final class KeptConnection implements DriverConnection
{
    /**
     * What a driver that is open says first to each connection, as journal-provider-attach writes it.
     */
    public const string OPEN_LINE = '{"journal":"open"}';

    /**
     * The line that has the driver held open, as journal-provider-attach reads it.
     */
    private const string KEEP_LINE = '{"journal":"keep"}';

    /**
     * @param  SocketConnection  $connection
     * @param  KeptDriverStore  $kept
     * @param  string  $actorId
     * @param  KeptDriverData  $driver
     * @param  bool  $hasSaidOpen  whether the driver's first line was read already
     */
    public function __construct(
        private readonly SocketConnection $connection,
        private readonly KeptDriverStore $kept,
        private readonly string $actorId,
        private readonly KeptDriverData $driver,
        private bool $hasSaidOpen,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(string $line): void
    {
        $this->connection->write($line);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readLine(): Option
    {
        $line = $this->connection->readLine();

        if ($this->hasSaidOpen) {
            return $line;
        }

        $this->hasSaidOpen = true;

        return $line->filter(static fn (string $said): bool => $said === self::OPEN_LINE)->isDefined()
            ? $this->connection->readLine()
            : $line;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasLineBefore(CarbonImmutable $moment): bool
    {
        return $this->connection->hasLineBefore($moment);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endInput(): void
    {
        $this->connection->endInput();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function letGo(): void
    {
        $this->connection->write(self::KEEP_LINE);

        $this->connection->close();

        $this->kept->put($this->actorId, $this->driver);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function close(): void
    {
        $this->connection->close();
    }
}
