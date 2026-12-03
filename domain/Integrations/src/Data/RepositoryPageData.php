<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Domain\Integrations\Dtos\GithubRepository;
use Domain\Integrations\Dtos\GithubRepositoryPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the repositories the connected account can read, the words they were searched by, and whether GitHub
 * has another page to read on.
 */
#[TypeScript]
final class RepositoryPageData extends Data
{
    /**
     * @param  list<RepositoryData>  $repositories
     */
    public function __construct(
        #[DataCollectionOf(RepositoryData::class)]
        public readonly array $repositories,
        public readonly string $words,
        public readonly int $page,
        public readonly bool $hasNextPage,
    ) {}

    /**
     * A page GitHub listed, narrowed to the repositories whose owner/name holds the words.
     */
    public static function fromGithubPage(GithubRepositoryPage $listed, int $page, string $words): self
    {
        $matching = array_filter($listed->repositories, fn (GithubRepository $one) => $one->isNamedBy($words));
        $repositories = array_values(array_map(RepositoryData::fromGithubRepository(...), $matching));

        return new self($repositories, $words, $page, $listed->hasNextPage);
    }
}
