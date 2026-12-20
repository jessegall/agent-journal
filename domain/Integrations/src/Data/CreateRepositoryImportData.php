<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Integrations\Attributes\RepositoryName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a new repository import is made with: the repository, written owner/name, and the commit its preview showed;
 * without one, the newest of its branch.
 */
final class CreateRepositoryImportData extends CommandData
{
    /**
     * @param  string  $repository
     * @param  Option<string>  $commit
     */
    public function __construct(
        #[Max(200), RepositoryName]
        public readonly string $repository,
        #[Regex('/^([0-9a-f]{40}|[0-9a-f]{64})$/')]
        public readonly Option $commit,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $repository
     * @param  string|Option<string>|null  $commit
     * @return static
     */
    public static function new(string $repository, string|Option|null $commit = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
