<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item of a list page: its key, its label, the line under it, the address it opens, its icon and the mark beside
 * it, such as busy or done.
 */
#[TypeScript]
final class ListPageItemData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $line,
        public readonly string $href,
        public readonly Icon $icon,
        public readonly string|null $mark = null,
        public readonly string|null $markLabel = null,
    ) {}
}
