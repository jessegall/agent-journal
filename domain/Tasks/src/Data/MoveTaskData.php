<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The project a task goes to, or none.
 */
final class MoveTaskData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(191)]
        public readonly string $project,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $project): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
