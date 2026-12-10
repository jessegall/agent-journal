<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Sharing;

use App\Deprecated\Sharing\Data\ShareListItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The shares and proposals the filters find, newest first, and where Show more goes on from when there are older ones.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareList extends Data
{
    /**
     * @param  list<ShareListItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(ShareListItemData::class)]
        public readonly array $items,
        public readonly string|null $after = null,
    ) {}
}
