<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Scripts\Enums\ScriptEffectType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptStageEffect extends Data
{
    public function __construct(
        public readonly ScriptEffectType $type,
        public readonly string $text,
        public readonly string|null $inbox = null,
    ) {}
}
