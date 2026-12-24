<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Words, made from the simple Markdown of the plugin into HTML that runs nothing.
 */
#[TypeScript]
final class DashboardTextBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Text->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Text;
    }

    public function __construct(
        public readonly string $html,
    ) {}
}
