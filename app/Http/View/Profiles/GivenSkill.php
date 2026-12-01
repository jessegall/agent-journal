<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Http\View\Skills\SkillRow;
use App\Skills\Enums\SkillAccess;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill a profile's agents get, as Access or Mandatory.
 */
#[TypeScript]
final class GivenSkill extends Data
{
    public function __construct(
        public readonly SkillRow $skill,
        public readonly SkillAccess $access,
    ) {}
}
