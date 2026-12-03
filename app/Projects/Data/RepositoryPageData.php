<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the repositories the owner's connected account can read, the words they were searched by, and whether
 * there is another page to read on.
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
     * No repository: no account of the service is connected, or nothing connects one.
     */
    public static function none(int $page, string $words): self
    {
        return self::from(['repositories' => [], 'words' => $words, 'page' => $page, 'hasNextPage' => false]);
    }
}
