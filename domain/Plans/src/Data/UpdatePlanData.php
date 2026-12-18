<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a plan; a field left out is not changed.
 */
final class UpdatePlanData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly PlanStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The value with only its status given.
     */
    public static function fromPlanStatus(PlanStatus $status): self
    {
        return self::from(['status' => $status]);
    }
}
