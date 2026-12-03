<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Sharing\Enums\ShareStatus;
use App\Sharing\Data\ShareMemberData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share's own tab: its state, the type of record it shares, its gateway, when it expires and the records it holds.
 */
#[TypeScript]
final class ShareDetailsView extends Data
{
    /**
     * @param  list<ShareMemberData>  $members
     */
    public function __construct(
        public readonly ShareStatus $state,
        public readonly string $recordType,
        public readonly string|null $gateway,
        public readonly CarbonImmutable $expires,
        #[DataCollectionOf(ShareMemberData::class)]
        public readonly array $members,
    ) {}
}
