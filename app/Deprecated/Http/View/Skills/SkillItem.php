<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Skills;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill in the list: what it is, where it comes from, how many profiles can load it and whether it is on; the
 * journal's own skill is always on.
 *
 * @deprecated
 */
#[TypeScript]
final class SkillItem extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $description,
        public readonly string $source,
        public readonly int $profileCount,
        public readonly bool $isOn,
        public readonly bool $isAlwaysOn,
    ) {}
}
