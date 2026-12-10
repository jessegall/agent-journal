<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Http\View\Skills\SkillItem;
use App\Deprecated\Skills\Enums\SkillAccess;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill a profile's agents get, as Access or Mandatory.
 *
 * @deprecated
 */
#[TypeScript]
final class GivenSkill extends Data
{
    public function __construct(
        public readonly SkillItem $skill,
        public readonly SkillAccess $access,
    ) {}
}
