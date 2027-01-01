<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;

/**
 * Keeps the space of the disk of each machine, which no container of the journal can see.
 */
final readonly class MachineDiskCache
{
    private const string KEY = 'terminals:machine-disks';

    /**
     * The seconds a report counts, so a gone machine drops out after a day.
     */
    private const int KEPT_SECONDS = 86400;

    public function __construct(private SharedValues $values) {}

    /**
     * Records the disk of the machine as it is now.
     */
    public function record(string $machineId, DiskSpace $space): void
    {
        $report = [
            'total' => $space->totalBytes,
            'free' => $space->freeBytes,
            'at' => CarbonImmutable::now()->getTimestamp(),
        ];

        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $reports): array => array_replace($reports, [$machineId => $report]),
        );
    }

    /**
     * The disk of each machine that reported within a day, by the machine.
     *
     * @return array<string, DiskSpace>
     */
    public function all(): array
    {
        $oldest = CarbonImmutable::now()->getTimestamp() - self::KEPT_SECONDS;

        $current = array_filter(
            $this->values->read(self::KEY),
            static fn (array $report): bool => $report['at'] > $oldest,
        );

        return array_map(static fn (array $report): DiskSpace => new DiskSpace($report['total'], $report['free']), $current);
    }
}
