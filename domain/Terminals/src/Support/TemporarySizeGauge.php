<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Override;

/**
 * Reads how much the temporary files of agents take on the machines of the users. They go a day after their last use.
 */
final readonly class TemporarySizeGauge implements HealthGauge
{
    /**
     * How many bytes they may take together.
     */
    private const int LIMIT = 10 * 1024 ** 3;

    public function __construct(
        private MachineSizeCache $sizes,
        private ActorNameReader $names,
        private MachinesApi $machines,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $sizes = $this->sizes->allOf(HealthMeasure::TemporaryFiles);

        if ($sizes === []) {
            return new None();
        }

        $causes = array_map($this->causeOf(...), array_keys($sizes), array_values($sizes));

        return new Some(
            new HealthReading(HealthMeasure::TemporaryFiles, (float) array_sum($sizes), self::LIMIT, $causes),
        );
    }

    /**
     * The user with what the files on their machine take.
     */
    private function causeOf(string $machineId, int $bytes): HealthCauseData
    {
        $ownerId = $this->machines->findById($machineId)
            ->map(static fn (MachineContract $machine): string => $machine->actorId)
            ->getOrElse($machineId);

        return HealthCauseData::of($this->names->nameOrGone($ownerId), HealthUnit::Bytes->write($bytes));
    }
}
