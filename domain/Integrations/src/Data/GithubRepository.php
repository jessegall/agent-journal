<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Data;

/**
 * One repository a GitHub account can read, as GitHub lists it: its numeric id, owner/name, whether it is private and
 * its default branch.
 */
final class GithubRepository extends Data
{
    public function __construct(
        #[ExternalId('GitHub')]
        public readonly string $id,
        public readonly string $fullName,
        public readonly bool $isPrivate,
        public readonly string $defaultBranch,
        public readonly string|null $description = null,
        public readonly string|null $updatedAt = null,
    ) {}

    /**
     * Whether its owner/name holds the words, without regard to case; no words name every repository.
     */
    public function isNamedBy(string $words): bool
    {
        if ($words === '') {
            return true;
        }

        $name = mb_strtolower($this->fullName);
        $term = mb_strtolower($words);

        return str_contains($name, $term);
    }
}
