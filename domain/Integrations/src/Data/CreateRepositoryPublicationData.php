<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryVisibility;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The repository a project is published to: its name and who can see it.
 */
final class CreateRepositoryPublicationData extends CommandData
{
    /**
     * @param  string  $name
     * @param  RepositoryVisibility  $visibility
     * @param  Option<string>  $group  the path of the group it goes to, such as acme/web; none for the user's own space
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(100), Regex('/^[A-Za-z0-9._-]+$/')]
        public readonly string $name,
        public readonly RepositoryVisibility $visibility,
        #[Max(255), Regex('/^[A-Za-z0-9._-]+(\/[A-Za-z0-9._-]+)*$/')]
        public readonly Option $group = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  RepositoryVisibility  $visibility
     * @param  Option<string>  $group
     * @return static
     */
    public static function new(string $name, RepositoryVisibility $visibility, Option $group = new None()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
