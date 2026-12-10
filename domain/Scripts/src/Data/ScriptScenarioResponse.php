<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptScenarioResponse extends Data
{
    public function __construct(public readonly string $name, public readonly bool $isSuccessful) {}
}
