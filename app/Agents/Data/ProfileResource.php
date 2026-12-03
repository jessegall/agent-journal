<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile as a page or an agent sees it: the key a start names, its name and what it does.
 */
#[TypeScript]
final class ProfileResource extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
    ) {}
}
