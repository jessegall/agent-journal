<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBarOrder;
use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Values beside each other as bars, from high to low or in the given order.
 */
#[TypeScript]
final class DashboardBarsBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Bars->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Bars;
    }

    /**
     * @param  list<DashboardBarData>  $items
     * @param  Option<string>  $title
     * @param  DashboardBarOrder  $order
     */
    public function __construct(
        #[DataCollectionOf(DashboardBarData::class)]
        public readonly array $items,
        public readonly Option $title = new None(),
        public readonly DashboardBarOrder $order = DashboardBarOrder::Value,
    ) {}
}
