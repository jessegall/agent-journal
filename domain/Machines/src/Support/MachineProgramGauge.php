<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Models\MachineProgram;
use Override;

/**
 * Reads whether the machine program this journal ships could not be fetched.
 */
final readonly class MachineProgramGauge implements HealthGauge
{
    /**
     * No release is to be refused.
     */
    private const int LIMIT = 0;

    public function __construct(private ProgramDownload $download) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $causes = $this->causes();

        return new Some(new HealthReading(HealthMeasure::MachineProgram, count($causes), self::LIMIT, $causes));
    }

    /**
     * The refused release of this version with why, if it is refused.
     *
     * @return list<HealthCauseData>
     */
    private function causes(): array
    {
        $version = $this->download->version();
        $causes = [];

        foreach (MachineProgram::refused($version)->get() as $program) {
            $reason = match ($program->reason) {
                'seal' => __('machines.health.program_seal'),
                'files' => __('machines.health.program_files'),
                default => __('machines.health.program_download'),
            };

            $causes[] = HealthCauseData::of("journal-machine {$version}", $reason);
        }

        return $causes;
    }
}
