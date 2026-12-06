<?php

declare(strict_types=1);

namespace App\Skills\Commands\EnableSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * The owner switches a switched-off skill on again.
 *
 * @extends SkillCommand<null>
 */
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class EnableSkillCommand extends SkillCommand
{
    public function __construct(public string $skill) {}
}
