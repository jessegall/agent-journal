<?php

declare(strict_types=1);

namespace App\Engine\Setups\Data;

use App\Engine\Data\CommandData;
use App\Engine\Setups\Enums\SetupRunChange;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What happened to a setup run, and the stage it reached.
 */
final class RecordSetupProgressData extends CommandData
{
    public function __construct(
        public readonly SetupRunChange $change,
        #[Min(1), Max(20)]
        public readonly int $stage,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(SetupRunChange $change, int $stage): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
