<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a plan; a field left out is not changed.
 */
final class UpdatePlanData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly PlanStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $brief = new Optional(),
        PlanStatus|Optional $status = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromPlanStatus(PlanStatus $status): self
    {
        return self::new(status: $status);
    }
}
