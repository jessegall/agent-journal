<?php

declare(strict_types=1);

namespace App\Skills\Commands\SetProfileSkillAccess;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;
use App\Skills\SwitchableSkillCheck;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SetProfileSkillAccessHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        #[Resolver]
        private ProfileSkillResolver $skill,

        // ----------[ Dependencies ]----------

        private SkillRepository $skills,
        private CurrentActor $actors,

    ) {}

    public function handle(SetProfileSkillAccessCommand $command): void
    {
        $key = SwitchableSkillCheck::switchable($this->skills, SkillKey::fromString($command->skill));
        $profile = $this->profile->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $actor = $this->actors->actor();

        $known = $this->skill->withScope(fn (JournalBuilder $query) => $this->accessOf($query, $profile, $key))
            ->optional()
            ->resolve();

        if ($known->isDefined()) {
            $known->get()->changeAccess($command->access, $actor);
        } elseif ($command->access !== SkillAccess::Access) {
            ProfileSkill::create($profile, $key, $command->access, $actor);
        }
    }

    /**
     * @param  JournalBuilder<ProfileSkill>  $query
     */
    private function accessOf(JournalBuilder $query, Profile $profile, SkillKey $key): void
    {
        $query->ofProfile($profile->id)->ofSkill($key->key);
    }
}
