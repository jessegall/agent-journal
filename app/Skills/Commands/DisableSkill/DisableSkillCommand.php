<?php

declare(strict_types=1);

namespace App\Skills\Commands\DisableSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * The owner switches a skill off for the whole journal: it still shows, but no agent is given it.
 *
 * @extends SkillCommand<null>
 */
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class DisableSkillCommand extends SkillCommand
{
    public function __construct(public string $skill) {}
}
