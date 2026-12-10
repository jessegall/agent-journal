<?php

declare(strict_types=1);

namespace App\Skills\Commands\SwitchSkill;

use App\Skills\Enums\SkillSwitch;
use App\Skills\SkillCommand;

/**
 * The owner switches a skill off, or a switched-off skill on again.
 *
 * @extends SkillCommand<null>
 *
 * @deprecated
 */
final readonly class SwitchSkillCommand extends SkillCommand
{
    public function __construct(public SkillSwitch $switch, public string $skill) {}
}
