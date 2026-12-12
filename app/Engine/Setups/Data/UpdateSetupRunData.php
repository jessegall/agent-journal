<?php

declare(strict_types=1);

namespace App\Engine\Setups\Data;

use App\Engine\Setups\Enums\SetupRunChange;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * What happened to a setup run, and the stage it reached.
 */
final class UpdateSetupRunData extends Data
{
    public function __construct(
        public readonly SetupRunChange $change,
        #[Min(1), Max(20)]
        public readonly int $stage,
    ) {}
}
