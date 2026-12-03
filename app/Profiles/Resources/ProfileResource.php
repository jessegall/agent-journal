<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile as a page or an agent sees it: the key a start names, its name and what it does.
 */
#[TypeScript]
final class ProfileResource extends Resource
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
    ) {}
}
