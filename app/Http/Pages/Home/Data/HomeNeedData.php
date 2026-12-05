<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Data;

use App\Processes\Enums\Tone;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item that needs the owner: what it is, a line on where it comes from, and the one action that answers it.
 */
#[TypeScript]
final class HomeNeedData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $line,
        public readonly string $actionLabel,
        public readonly string $href,
        public readonly Tone $tone,
    ) {}
}
