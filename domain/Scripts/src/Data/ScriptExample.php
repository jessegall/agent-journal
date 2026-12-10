<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptExample extends Data
{
    public function __construct(
        #[MapInputName('id')]
        public readonly string $key,
        public readonly string $group,
        public readonly string $level,
        public readonly string $title,
        public readonly string $source,
        public readonly ScriptScenario $scenario,
    ) {}
}
