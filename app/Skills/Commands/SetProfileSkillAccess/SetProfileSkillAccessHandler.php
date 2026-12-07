<?php

declare(strict_types=1);

namespace App\Skills\Commands\SetProfileSkillAccess;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;
use App\Skills\SwitchableSkillCheck;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SetProfileSkillAccessHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,


        // ----------[ Dependencies ]----------

        private SkillRepository $skills,

    ) {}

    public function handle(SetProfileSkillAccessCommand $command): void
    {
        $key = SwitchableSkillCheck::switchable($this->skills, SkillKey::fromString($command->skill));
        $profile = $this->profile->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $actor = $command->actor();

        $known = $profile->skillAccessOf($key);

        if ($known->isDefined()) {
            $known->get()->changeAccess($command->access, $actor);
        } elseif ($command->access !== SkillAccess::Access) {
            ProfileSkill::create($profile, $key, $command->access, $actor);
        }
    }

}
