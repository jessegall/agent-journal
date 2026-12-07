<?php

declare(strict_types=1);

namespace App\Skills\Commands\SwitchSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Skills\Enums\SkillSwitch;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * The owner switches a skill off, or a switched-off skill on again.
 *
 * @extends SkillCommand<null>
 */
#[HandledBy(SwitchSkillHandler::class)]
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class SwitchSkillCommand extends SkillCommand
{
    public function __construct(public SkillSwitch $switch, public string $skill) {}
}
