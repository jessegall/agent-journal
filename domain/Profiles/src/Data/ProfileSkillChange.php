<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Skills\Enums\SkillAccess;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProfileSkillChange extends Data
{
    public function __construct(
        public readonly string $skill,
        public readonly SkillAccess $expected,
        public readonly SkillAccess $access,
    ) {}
}
