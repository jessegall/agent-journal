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
 * A file of the project, with the line it is about.
 */
#[TypeScript]
final class DashboardFileBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::File->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::File;
    }

    /**
     * @param  string  $path  from the root of the project
     * @param  Option<int>  $line
     */
    public function __construct(
        public readonly string $path,
        public readonly Option $line = new None(),
    ) {}
}
