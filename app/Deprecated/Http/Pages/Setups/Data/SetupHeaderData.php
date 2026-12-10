<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar above a page in the setup frame: the name of what it belongs to and the stage dots, none on a page outside
 * the stages.
 *
 * @deprecated
 */
#[TypeScript]
final class SetupHeaderData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly int|null $stage,
        public readonly int $stageCount,
    ) {}
}
