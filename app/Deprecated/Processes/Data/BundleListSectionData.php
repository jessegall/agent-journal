<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Data\BundleListItemData;

/**
 * The props of the review list's native section for module rule bundles: those waiting for activation at their exact
 * digest, each activated with its own idempotency key.
 *
 * @deprecated
 */
#[TypeScript]
final class BundleListSectionData extends Data
{
    /**
     * @param  list<BundleListItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(BundleListItemData::class)]
        public readonly array $items,
    ) {}
}
