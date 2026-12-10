<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SetProfileSkillAccess;

use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\SwitchableSkillValidator;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;

/**
 * @deprecated
 */
final readonly class SetProfileSkillAccessHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private SkillCatalogue $skills,

    ) {}

    public function handle(SetProfileSkillAccessCommand $command): void
    {
        $key = $this->switchableKey($command);

        $this->profile->withKey($command->profile)->resolve()->setSkillAccess($key, $command->access, $command->actor());
    }

    private function switchableKey(SetProfileSkillAccessCommand $command): SkillKey
    {
        $key = SkillKey::fromString($command->skill);

        return SwitchableSkillValidator::switchable($this->skills, $key);
    }
}
