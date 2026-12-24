<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A block of a type this journal does not know.
 */
#[TypeScript]
final class DashboardUnsupportedBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Unsupported->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Unsupported;
    }
}
