<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SetProfileSkillAccess;

use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\SwitchableSkillCheck;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;

final readonly class SetProfileSkillAccessHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(new ProfileScope())]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private SkillRepository $skills,

    ) {}

    public function handle(SetProfileSkillAccessCommand $command): void
    {
        $key = $this->switchableKey($command);

        $this->profile->resolve()->setSkillAccess($key, $command->access, $command->actor());
    }

    private function switchableKey(SetProfileSkillAccessCommand $command): SkillKey
    {
        $key = SkillKey::fromString($command->skill);

        return SwitchableSkillCheck::switchable($this->skills, $key);
    }
}
