<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Integrations\Attributes\RepositoryName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a new repository import is made with: the repository, written owner/name, the commit its preview showed, the
 * newest when there is none, and the branch chosen, its default one when there is none.
 */
final class CreateRepositoryImportData extends CommandData
{
    /**
     * @param  string  $repository
     * @param  Option<string>  $commit
     * @param  Option<string>  $branch
     */
    public function __construct(
        #[Max(200), RepositoryName]
        public readonly string $repository,
        #[Regex('/^([0-9a-f]{40}|[0-9a-f]{64})$/')]
        public readonly Option $commit,
        #[Max(255)]
        public readonly Option $branch,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $repository
     * @param  string|Option<string>|null  $commit
     * @param  string|Option<string>|null  $branch
     * @return static
     */
    public static function new(
        string $repository,
        string|Option|null $commit = null,
        string|Option|null $branch = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
