<?php

declare(strict_types=1);

namespace App\Skills\Commands\SwitchSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Enums\SkillSwitch;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * The owner switches a skill off, or a switched-off skill on again.
 *
 * @extends SkillCommand<null>
 */
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class SwitchSkillCommand extends SkillCommand
{
    public function __construct(public string $skill, public SkillSwitch $switch) {}
}
