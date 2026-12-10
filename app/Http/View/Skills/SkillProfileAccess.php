<?php

declare(strict_types=1);

namespace App\Http\View\Skills;

use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one profile's agents get of the skill read beside the list: none, access, or mandatory.
 *
 * @deprecated
 */
#[TypeScript]
final class SkillProfileAccess extends Data
{
    public function __construct(
        public readonly StartProfileKey $profileKey,
        public readonly string $profileLabel,
        public readonly SkillAccess $access,
    ) {}
}
