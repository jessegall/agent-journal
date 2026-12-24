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

/**
 * Text in a fixed font, with the number of its first line and the lines that matter.
 */
#[TypeScript]
final class DashboardCodeBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Code->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Code;
    }

    /**
     * @param  string  $text
     * @param  Option<string>  $title
     * @param  Option<int>  $firstLine
     * @param  list<int>  $marked
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $title = new None(),
        public readonly Option $firstLine = new None(),
        public readonly array $marked = [],
    ) {}
}
