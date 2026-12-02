<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile the calling agent may start a subagent of: the key agents_start takes, its name and what it does.
 */
#[TypeScript]
final class StartableProfileData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
    ) {}
}
