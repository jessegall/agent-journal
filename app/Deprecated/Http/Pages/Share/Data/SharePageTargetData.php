<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share\Data;

use App\Deprecated\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Deprecated\Sharing\Enums\ShareStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen share's header on every tab of its page: its id, number, state, what it shares and its tabs.
 *
 * @deprecated
 */
#[TypeScript]
final class SharePageTargetData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly bool $isProposal,
        public readonly ShareStatus $status,
        public readonly string $recordType,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
    ) {}
}
