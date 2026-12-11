<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\StateTone;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The state a reader shows as a badge: its word and its tone.
 */
#[TypeScript]
final class ReaderStateData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly StateTone $tone,
    ) {}
}
