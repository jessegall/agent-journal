<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The messages waiting unread, as the pill at Home's top right says it, and where they are read.
 *
 * @deprecated
 */
#[TypeScript]
final class HomeUnreadData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
    ) {}
}
