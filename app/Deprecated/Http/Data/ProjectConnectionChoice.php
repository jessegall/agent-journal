<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProjectConnectionChoice extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly Icon $icon,
        public readonly string $heading,
    ) {}
}
