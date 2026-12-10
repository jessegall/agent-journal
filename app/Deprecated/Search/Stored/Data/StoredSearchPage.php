<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Stored\Data;

use App\Deprecated\Search\Enums\SearchStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use App\Deprecated\Search\Stored\Data\StoredSearchHit;

/**
 * One page a search answered, as its stored state keeps it to replay: its status, its hits and the narrower scopes.
 *
 * @deprecated
 */
final class StoredSearchPage extends Data
{
    /**
     * @param  list<StoredSearchHit>  $hits
     * @param  list<string>  $narrower
     */
    public function __construct(
        public readonly SearchStatus $status,
        #[DataCollectionOf(StoredSearchHit::class)]
        public readonly array $hits,
        #[MapInputName('narrowerScopes')]
        public readonly array $narrower,
    ) {}
}
