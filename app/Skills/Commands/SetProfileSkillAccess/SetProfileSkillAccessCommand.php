<?php

declare(strict_types=1);

namespace App\Skills\Commands\SetProfileSkillAccess;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Enums\SkillAccess;
use App\Skills\Policies\SkillAuthoringPolicy;
use App\Support\Command;

/**
 * The owner sets what a profile's agents get of a skill: none, access, or mandatory at the start of a session. The
 * skills page and the profile page both send it.
 *
 * @extends Command<null>
 */
#[Authorize(SkillAuthoringPolicy::class, AccessType::Edit)]
final readonly class SetProfileSkillAccessCommand extends Command
{
    public function __construct(
        public string $profile,
        public string $skill,
        public SkillAccess $access,
    ) {}
}
