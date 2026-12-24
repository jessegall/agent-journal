<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The name an integration account gets.
 */
final class RenameIntegrationAccountData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(60)]
        public readonly string $name,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
