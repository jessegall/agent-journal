<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The branch a project's repository is cloned on.
 */
final class CloneProjectRepositoryData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(250)]
        public readonly string $branch,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $branch): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
