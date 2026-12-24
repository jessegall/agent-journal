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
 * Labels with their words.
 */
#[TypeScript]
final class DashboardFactsBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Facts->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Facts;
    }

    /**
     * @param  list<DashboardFactData>  $items
     * @param  Option<string>  $title
     */
    public function __construct(
        #[DataCollectionOf(DashboardFactData::class)]
        public readonly array $items,
        public readonly Option $title = new None(),
    ) {}
}
