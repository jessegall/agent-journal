<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Attributes\RepositoryName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a new repository import is made with: the repository, written owner/name, and the branch and commit its preview
 * showed.
 */
final class CreateRepositoryImportData extends CommandData
{
    public function __construct(
        #[Max(200), RepositoryName]
        public readonly string $repository,
        #[Max(250)]
        public readonly string $branch,
        #[Regex('/^([0-9a-f]{40}|[0-9a-f]{64})$/')]
        public readonly string $commit,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $repository, string $branch, string $commit): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The address the repository is cloned from.
     */
    public function remote(): string
    {
        return "https://github.com/{$this->repository}.git";
    }
}
