<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * Blocks that stand beside each other where there is room.
 */
#[TypeScript]
final class DashboardSideBySideBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::SideBySide->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::SideBySide;
    }

    /**
     * @param  list<DashboardBlockData>  $blocks
     */
    public function __construct(
        #[TypeScriptType('list<'.self::ANY_BLOCK.'>')]
        public readonly array $blocks,
    ) {}
}
