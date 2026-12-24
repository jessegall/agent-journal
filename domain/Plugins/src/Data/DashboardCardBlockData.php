<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * Blocks together in a frame, under a title.
 */
#[TypeScript]
final class DashboardCardBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Card->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Card;
    }

    /**
     * @param  list<DashboardBlockData>  $blocks
     * @param  Option<string>  $title
     */
    public function __construct(
        #[TypeScriptType('list<'.self::ANY_BLOCK.'>')]
        public readonly array $blocks,
        public readonly Option $title = new None(),
    ) {}
}
