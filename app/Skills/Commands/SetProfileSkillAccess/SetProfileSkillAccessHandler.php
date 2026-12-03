<?php

declare(strict_types=1);

namespace App\Skills\Commands\SetProfileSkillAccess;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;
use App\Skills\SkillSwitches;

final readonly class SetProfileSkillAccessHandler implements CommandHandler
{
    public function __construct(private SkillRepository $skills, private CurrentActor $actors) {}

    public function handle(SetProfileSkillAccessCommand $command): void
    {
        $key = SkillSwitches::switchable($this->skills, SkillKey::fromString($command->skill));
        $profile = Profile::findLockedByKey(ProfileKey::fromString($command->profile));
        $actor = $this->actors->actor();
        $known = ProfileSkill::findOf($profile, $key);

        if ($known !== null) {
            $known->changeAccess($command->access, $actor);
        } elseif ($command->access !== SkillAccess::Access) {
            ProfileSkill::create($profile, $key, $command->access, $actor);
        }
    }
}
