<?php

declare(strict_types=1);

namespace App\Skills\Commands\DisableSkill;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandHandler;
use App\Models\Skills\DisabledSkill;
use App\Skills\Contracts\SkillResolver;
use App\Skills\SkillSwitches;
use App\Values\SkillKey;

final readonly class DisableSkillHandler implements CommandHandler
{
    public function __construct(private SkillResolver $skills, private CurrentActor $actors) {}

    public function handle(DisableSkillCommand $command): void
    {
        $key = SkillSwitches::switchable($this->skills, SkillKey::from($command->skill));

        if (DisabledSkill::findOf($key) === null) {
            DisabledSkill::disable($key, $this->actors->actor());
        }
    }
}
