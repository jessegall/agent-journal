<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\RepositoryVisibility;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The repository a project is published to: its name and who can see it.
 */
final class CreateRepositoryPublicationData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(100), Regex('/^[A-Za-z0-9._-]+$/')]
        public readonly string $name,
        public readonly RepositoryVisibility $visibility,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name, RepositoryVisibility $visibility): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
