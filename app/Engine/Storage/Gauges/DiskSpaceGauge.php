<?php

declare(strict_types=1);

namespace App\Engine\Storage\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Storage\DiskWatch;
use App\Engine\Storage\Dto\Disk;
use Override;

/**
 * Reads how many disks the journal writes on have little room left.
 */
final readonly class DiskSpaceGauge implements HealthGauge
{
    /**
     * Every disk is to have room.
     */
    private const int LIMIT = 0;

    public function __construct(private DiskWatch $watch) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $disks = $this->watch->disks();

        if ($disks === []) {
            return new None();
        }

        $low = array_values(array_filter($disks, static fn (Disk $disk): bool => $disk->isLow()));
        $causes = array_map(self::causeOf(...), $low);

        return new Some(new HealthReading(HealthMeasure::DiskSpace, count($low), self::LIMIT, $causes));
    }

    /**
     * The disk with what is free on it.
     */
    private static function causeOf(Disk $disk): HealthCauseData
    {
        $key = $disk->isCritical()
            ? 'core.engine.health.cause.disk_critical'
            : 'core.engine.health.cause.disk_low';

        $free = (string) round($disk->freeBytes / 1073741824, 1);

        return HealthCauseData::of($disk->name, __($key, ['free' => $free]));
    }
}
