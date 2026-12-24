<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Lines with a title, a note and a sign.
 */
#[TypeScript]
final class DashboardListBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::List->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::List;
    }

    /**
     * @param  list<DashboardListItemData>  $items
     * @param  Option<string>  $title
     */
    public function __construct(
        #[DataCollectionOf(DashboardListItemData::class)]
        public readonly array $items,
        public readonly Option $title = new None(),
    ) {}
}
