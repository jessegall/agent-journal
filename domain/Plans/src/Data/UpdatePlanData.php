<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a plan: each part left out stays as it is.
 */
final class UpdatePlanData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly PlanStatus|Optional $status = new Optional(),
    ) {}
}
