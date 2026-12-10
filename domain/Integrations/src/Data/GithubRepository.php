<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use App\Deprecated\Projects\Data\RepositoryData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

/**
 * One repository a GitHub account can read, as GitHub lists it: its numeric id, owner/name, whether it is private and
 * its default branch.
 *
 * @deprecated
 */
final class GithubRepository extends Data
{
    #[Computed, ExternalId('GitHub')]
    public string $id {
        get => $this->repository->id;
    }

    #[Computed]
    public string $fullName {
        get => $this->repository->fullName;
    }

    #[Computed]
    public bool $isPrivate {
        get => $this->repository->isPrivate;
    }

    #[Computed]
    public string|null $description {
        get => $this->repository->description;
    }

    #[Computed]
    public string|null $updatedAt {
        get => $this->repository->updatedAt;
    }

    public function __construct(
        #[Hidden]
        public readonly RepositoryData $repository,
        public readonly string $defaultBranch,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $keys = array_flip(['id', 'fullName', 'isPrivate', 'description', 'updatedAt']);
        $fields = array_intersect_key($properties, $keys);

        if (self::hasFields($fields)) {
            $properties['repository'] = $fields;
        }

        return array_diff_key($properties, $fields);
    }

    /**
     * Whether its owner/name holds the words, without regard to case; no words name every repository.
     */
    public function isNamedBy(string $words): bool
    {
        if (! $this->hasWords($words)) {
            return true;
        }

        $name = mb_strtolower($this->fullName);
        $term = mb_strtolower($words);

        return str_contains($name, $term);
    }

    /** @phpstan-assert-if-true !array{} $fields */
    private static function hasFields(mixed $fields): bool
    {
        return $fields !== [];
    }

    /** @phpstan-assert-if-true !'' $words */
    private function hasWords(string $words): bool
    {
        return $words !== '';
    }

    /**
     * @param  array<string, mixed>  $listed
     */
    public static function repositoryOf(array $listed): self
    {
        $description = $listed['description'] ?? null;
        $updatedAt = $listed['updated_at'] ?? null;
        $description = is_string($description) ? $description : null;
        $updatedAt = is_string($updatedAt) ? $updatedAt : null;

        return self::from([
            'repository' => [
                'id' => (string) $listed['id'],
                'fullName' => (string) $listed['full_name'],
                'isPrivate' => (bool) $listed['private'],
                'description' => $description,
                'updatedAt' => $updatedAt,
            ],
            'defaultBranch' => (string) $listed['default_branch'],
        ]);
    }
}
