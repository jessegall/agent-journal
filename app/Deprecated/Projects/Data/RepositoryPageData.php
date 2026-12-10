<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Projects\Data\RepositoryData;

/**
 * One page of the repositories the owner's connected account can read, the words they were searched by, and the
 * page to read on, none on the last page.
 *
 * @deprecated
 */
#[TypeScript]
final class RepositoryPageData extends Data
{
    #[Computed]
    public int|null $nextPage {
        get => $this->hasNextPage ? $this->page + 1 : null;
    }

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
