<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Domain\Integrations\Dtos\GithubRepository;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One repository the connected account can read, as the repository list shows it.
 */
#[TypeScript]
final class RepositoryData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $fullName,
        public readonly bool $isPrivate,
    ) {}

    public static function fromGithubRepository(GithubRepository $repository): self
    {
        return new self($repository->id, $repository->fullName, $repository->isPrivate);
    }
}
