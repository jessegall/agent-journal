<?php

declare(strict_types=1);

namespace App\Skills\Commands\SetProfileSkillAccess;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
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
        $key = $this->switchableKey($command);
        $profile = $this->lockedProfile($command);
        $profile->setSkillAccess($key, $command->access, $command->actor());
    }

    private function switchableKey(SetProfileSkillAccessCommand $command): SkillKey
    {
        $key = SkillKey::fromString($command->skill);

        return SwitchableSkillCheck::switchable($this->skills, $key);
    }

    private function lockedProfile(SetProfileSkillAccessCommand $command): Profile
    {
        $scope = new ProfileKeyScope($command->profile);

        return $this->profile->withScope($scope)->locked()->one()->resolve();
    }
}
