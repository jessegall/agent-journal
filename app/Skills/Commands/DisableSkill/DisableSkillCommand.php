<?php

declare(strict_types=1);

namespace App\Skills\Commands\DisableSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Policies\SkillAuthoringPolicy;
use App\Support\Command;

/**
 * The owner switches a skill off for the whole journal: it still shows, but no agent is given it.
 *
 * @extends Command<null>
 */
#[Authorize(SkillAuthoringPolicy::class, AccessType::Edit)]
final readonly class DisableSkillCommand extends Command
{
    public function __construct(public string $skill) {}
}
