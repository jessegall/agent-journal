<?php

declare(strict_types=1);

namespace App\Agents\Activity\Data;

use App\Web\Attributes\CopyScoped;
use App\Http\Components\Collection\LayoutRowData;
use App\Web\Attributes\Bounded;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[WindowOnly, CopyScoped, OptionalProp, Live(Live::AGENT_ACTIVITY)]
final class ActivityPaneData extends Data
{
    /** @use Buildable<ActivityPaneDataFields> */
    use Buildable;

    protected const string FIELDS = ActivityPaneDataFields::class;

    /** @param list<LayoutRowData> $items */
    public function __construct(
        #[DataCollectionOf(LayoutRowData::class), Bounded(8)]
        public readonly array $items,
        public readonly string $fullUrl,
    ) {}
}
