<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptTraceStep extends Data
{
    /**
     * @param  list<ScriptStageEffect>  $effects
     */
    public function __construct(
        public readonly string $node,
        public readonly string $label,
        public readonly string|null $port,
        public readonly string|null $next,
        #[DataCollectionOf(ScriptStageEffect::class)]
        public readonly array $effects = [],
    ) {}
}
