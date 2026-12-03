<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Sharing\Resources\ShareRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The shares and proposals the filters find, newest first, and where Show more goes on from when there are older ones.
 */
#[TypeScript]
final class ShareList extends Data
{
    /**
     * @param  list<ShareRowData>  $rows
     */
    public function __construct(
        #[DataCollectionOf(ShareRowData::class)]
        public readonly array $rows,
        public readonly string|null $after,
    ) {}
}
