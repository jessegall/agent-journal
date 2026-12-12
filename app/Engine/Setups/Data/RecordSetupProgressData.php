<?php

declare(strict_types=1);

namespace App\Engine\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Setups\Enums\SetupRunChange;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What happened to a setup run, and the stage it reached.
 */
final class RecordSetupProgressData extends JournalData
{
    public function __construct(
        public readonly SetupRunChange $change,
        #[Min(1), Max(20)]
        public readonly int $stage,
    ) {}
}
