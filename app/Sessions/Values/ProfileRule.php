<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One rule a profile works under: its number and its text.
 */
#[TypeScript]
final class ProfileRule extends Data
{
    public function __construct(
        public readonly int $number,
        public readonly string $text,
    ) {}
}
