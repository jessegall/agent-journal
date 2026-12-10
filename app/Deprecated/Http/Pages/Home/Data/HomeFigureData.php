<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of this week's numbers on Home and what it counts.
 *
 * @deprecated
 */
#[TypeScript]
final class HomeFigureData extends Data
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
    ) {}
}
