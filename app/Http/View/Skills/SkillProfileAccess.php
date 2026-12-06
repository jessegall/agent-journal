<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Profiles\ProfileKey;
use App\Skills\Enums\SkillAccess;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one profile's agents get of the skill read beside the list: none, access, or mandatory.
 */
#[TypeScript]
final class SkillProfileAccess extends Data
{
    public function __construct(
        public readonly ProfileKey $profileKey,
        public readonly string $profileLabel,
        public readonly SkillAccess $access,
    ) {}
}
