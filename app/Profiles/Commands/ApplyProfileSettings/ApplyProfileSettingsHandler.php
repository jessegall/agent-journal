<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ApplyProfileSettings;

use App\Bus\Attributes\Atomic;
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
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Skills\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Applies the settings of a profile's draft to the profile and activates the result.
 */
final readonly class ApplyProfileSettingsHandler implements CommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ProfileSettingsService $settings,

    ) {}

    /**
     * @return Generator<int, ActivateProfilesCommand|SetProfileSkillAccessCommand, ProfileActivation|null, int>
     */
    public function handle(ApplyProfileSettingsCommand $command): Generator
    {
        ProfileDraft::createForKeys([$command->profile->key]);
        $draft = $this->draft->resolve();
        $settings = $draft->settingsAt($command->settingsVersion, $command->activeRevision);
        $profile = $this->profile->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $this->settings->assertCanSave($profile, $command->activeRevision, $settings);

        $proposal = ProfileProposal::amendSettings(new ProfileSettingsAmendment(
            $command->profile,
            $command->activeRevision,
            $settings,
        ));

        yield new ActivateProfilesCommand($proposal);

        foreach ($this->orderedSkillChanges($settings) as $change) {
            yield new SetProfileSkillAccessCommand($command->profile, skill: $change->skill, access: $change->access);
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
