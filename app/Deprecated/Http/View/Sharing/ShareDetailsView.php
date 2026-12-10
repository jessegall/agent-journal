<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Sharing;

use App\Deprecated\Sharing\Data\ShareMemberData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share's own tab: its state, the type of record it shares, its gateway, when it expires and the records it holds.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareDetailsView extends Data
{
    /**
     * @param  list<ShareMemberData>  $members
     */
    public function __construct(
        public readonly string $state,
        public readonly string $recordType,
        public readonly string|null $gateway,
        public readonly CarbonImmutable $expires,
        #[DataCollectionOf(ShareMemberData::class)]
        public readonly array $members,
    ) {}
}
