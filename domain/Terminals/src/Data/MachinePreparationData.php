<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Enums\MachinePreparationResult;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The result and last lines of the command that prepares one machine run.
 */
final class MachinePreparationData extends JournalData
{
    /**
     * @param  string  $runId
     * @param  MachinePreparationResult  $result
     * @param  Option<string>  $output
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly MachinePreparationResult $result,
        #[Max(4096)]
        public readonly Option $output = new None(),
    ) {}
}
