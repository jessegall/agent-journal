<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SetProfileSkillAccess;

use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\SwitchableSkillCheck;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new ProfileScope())]

final readonly class SetProfileSkillAccessHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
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
