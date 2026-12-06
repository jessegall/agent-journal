<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ApplyProfileSettings;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use App\Profiles\Data\ProfileActivation;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Data\ProfileSkillChange;
use App\Profiles\Dtos\ProfileSettingsAmendment;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileProposal;
use App\Profiles\ProfileSettingsService;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Skills\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('The profile revision and its skills change together.')]
final readonly class ApplyProfileSettingsHandler implements CommandHandler
{
    public function __construct(
        private ProfileSettingsService $settings,
        #[Resolver]
        private ProfileResolver $profileResolver,
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
    ) {}

    /**
     * @return Generator<int, ActivateProfilesCommand|SetProfileSkillAccessCommand, ProfileActivation|null, int>
     */
    public function handle(ApplyProfileSettingsCommand $command): Generator
    {
        ProfileDraft::createForKeys([$command->profile->key]);
        $draft = $this->profileDraftResolver->lockedFor($command->profile)->resolve();
        $settings = $draft->settingsAt($command->settingsVersion, $command->activeRevision);
        $profile = $this->profileResolver->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $this->settings->assertCanSave($profile, $command->activeRevision, $settings);

        $proposal = ProfileProposal::amendSettings(new ProfileSettingsAmendment(
            $command->profile,
            $command->activeRevision,
            $settings,
        ));

        yield new ActivateProfilesCommand($proposal);

        foreach ($this->orderedSkillChanges($settings) as $change) {
            yield new SetProfileSkillAccessCommand($command->profile, $change->skill, $change->access);
        }

        return $draft->finishSettings();
    }

    /** @return list<ProfileSkillChange> */
    private function orderedSkillChanges(ProfileSettingsData $settings): array
    {
        $skills = $settings->skills;
        usort($skills, fn ($left, $right) => $left->skill <=> $right->skill);

        return $skills;
    }
}
