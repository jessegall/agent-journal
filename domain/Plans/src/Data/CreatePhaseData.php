<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new phase is made with: its title and what is true when it is done.
 */
final class CreatePhaseData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Present]
        public readonly string $goal,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title, string $goal): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
