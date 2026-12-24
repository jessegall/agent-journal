<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A title above what follows.
 */
#[TypeScript]
final class DashboardHeadingBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Heading->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Heading;
    }

    public function __construct(
        public readonly string $text,
    ) {}
}
