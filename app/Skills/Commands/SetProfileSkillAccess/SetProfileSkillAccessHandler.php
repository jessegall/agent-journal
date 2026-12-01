<?php

declare(strict_types=1);

namespace App\Skills\Commands\SetProfileSkillAccess;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandHandler;
use App\Models\Profiles\Profile;
use App\Models\Skills\ProfileSkill;
use App\Skills\Contracts\SkillResolver;
use App\Skills\Enums\SkillAccess;
use App\Skills\SkillSwitches;
use App\Values\ProfileKey;
use App\Values\SkillKey;

final readonly class SetProfileSkillAccessHandler implements CommandHandler
{
    public function __construct(private SkillResolver $skills, private CurrentActor $actors) {}

    public function handle(SetProfileSkillAccessCommand $command): void
    {
        $key = SkillSwitches::switchable($this->skills, SkillKey::from($command->skill));
        $profile = Profile::findByKey(ProfileKey::from($command->profile));
        $actor = $this->actors->actor();
        $known = ProfileSkill::findOf($profile, $key);

        if ($known !== null) {
            $known->changeAccess($command->access, $actor);
        } elseif ($command->access !== SkillAccess::Access) {
            ProfileSkill::create($profile, $key, $command->access, $actor);
        }
    }
}
