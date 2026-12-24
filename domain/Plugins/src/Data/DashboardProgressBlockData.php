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
 * How much of each whole is done.
 */
#[TypeScript]
final class DashboardProgressBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Progress->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Progress;
    }

    /**
     * @param  list<DashboardProgressData>  $items
     * @param  Option<string>  $title
     */
    public function __construct(
        #[DataCollectionOf(DashboardProgressData::class)]
        public readonly array $items,
        public readonly Option $title = new None(),
    ) {}
}
