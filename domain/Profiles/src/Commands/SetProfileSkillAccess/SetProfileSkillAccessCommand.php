<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SetProfileSkillAccess;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Policies\SkillPolicy;
use Domain\Profiles\ProfileCommand;

/**
 * The owner sets what a profile's agents get of a skill: none, access, or mandatory at the start of a session. The
 * skills page and the profile page both send it.
 *
 * @extends ProfileCommand<null>
 */
#[HandledBy(SetProfileSkillAccessHandler::class)]
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class SetProfileSkillAccessCommand extends ProfileCommand
{
    public function __construct(
        public StartProfileKey $profile,
        public SkillAccess $access,
        public string $skill,
    ) {}
}
