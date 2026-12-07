<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileSettings;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Data\ProfileSkillChange;
use Domain\Profiles\Dtos\ProfileSettingsAmendment;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProfileSettingsService;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new ProfileScope())]

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Applies the settings of a profile's draft to the profile and activates the result.
 */
final readonly class ApplyProfileSettingsHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        #[Lock]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ProfileSettingsService $settings,

    ) {}

    /**
     * @return Generator<int, ActivateProfilesCommand|SetProfileSkillAccessCommand, ProfileActivation|null, int>
     */
    public function handle(ApplyProfileSettingsCommand $command): Generator
    {
        $profileKey = $command->profile;

        $draft = $this->draftFor($profileKey);

        $activeRevision = $command->activeRevision;

        $settings = $draft->settingsAt($command->settingsVersion, $activeRevision);

        $this->assertCanSaveSettings($activeRevision, $settings);

        $proposal = ProfileProposal::amendSettings(new ProfileSettingsAmendment(
            $profileKey,
            $activeRevision,
            $settings,
        ));

        yield new ActivateProfilesCommand($proposal);

        foreach ($this->orderedSkillChanges($settings) as $change) {
            yield new SetProfileSkillAccessCommand($profileKey, skill: $change->skill, access: $change->access);
        }

        return $draft->finishSettings();
    }

    private function draftFor(StartProfileKey $profileKey): ProfileDraft
    {
        ProfileDraft::createForKeys([$profileKey->key]);

        return $this->draft->resolve();
    }

    private function assertCanSaveSettings(int $activeRevision, ProfileSettingsData $settings): void
    {
        $profile = $this->profile->resolve();
        $this->settings->assertCanSave($profile, $activeRevision, $settings);
    }

    /** @return list<ProfileSkillChange> */
    private function orderedSkillChanges(ProfileSettingsData $settings): array
    {
        $skills = $settings->skills;
        usort($skills, fn ($left, $right) => $left->skill <=> $right->skill);

        return $skills;
    }
}
