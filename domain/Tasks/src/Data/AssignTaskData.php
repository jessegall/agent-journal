<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Who a task goes to: a user, an agent, or anyone.
 */
final class AssignTaskData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(191)]
        public readonly string $holder,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $holder): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
