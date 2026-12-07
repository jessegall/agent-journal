<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Bus\Enums\CommandEntry;
use Domain\Chat\Commands\PostChatMessage\PostChatMessageCommand;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Domain\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Domain\Profiles\Events\ProfileRevisionRevoked;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileKey;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Dtos\DraftExpectation;
use App\Sessions\Contracts\SessionRevisionRevoked;
use App\Skills\Enums\SkillAccess;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Data\ScriptSource;
use PHPUnit\Framework\Assert;
use Tests\Support\Seeding\Exceptions\FixtureRefused;

/**
 * The journal's profiles as a test needs them: the built-in ones installed only when the test asks, with the host's
 * authority, and drafts and activations through the profile commands, read back as their saved revision.
 */
trait ArrangesProfiles
{
    /**
     * Installs the built-in profiles as the host does at its start.
     */
    public function installProfiles(): self
    {
        if (! $this->hasBuiltInProfiles) {
            $this->runAsJournal(CommandEntry::HostControl, 'built-in profiles', new InstallBuiltInProfilesCommand());
            $this->hasBuiltInProfiles = true;
        }

        return $this;
    }

    public function activatedProfile(ProfileProposal $proposal, DraftExpectation|null $expectation = null): self
    {
        $this->run(new ActivateProfilesCommand($proposal, $expectation ?? new DraftExpectation()));

        return $this;
    }

    public function activatedSavedProfile(ProfileProposal $proposal, string ...$versions): self
    {
        $expectation = DraftExpectation::fromOptions($versions);

        return $this->activatedProfile($proposal, $expectation);
    }

    public function retireProfile(ProfileKey $key): void
    {
        $this->asOwner(new RevokeProfilesCommand([$key]));
    }

    public function revokedProfileRevision(ProfileKey $key, int $revision, string $reference): SessionRevisionRevoked
    {
        return new ProfileRevisionRevoked($key, $revision, $reference);
    }

    /** @return list<string> */
    public function activeProfileKeys(): array
    {
        return ProfileResolver::current()->many()->resolve()->pluck('key.key')->all();
    }

    public function listedProfileCount(): int
    {
        return Profile::query()->listed()->count();
    }

    public function setProfileSkillAccess(ProfileKey $profile, string $skill, SkillAccess $access): void
    {
        $this->asOwner(new SetProfileSkillAccessCommand($profile, skill: $skill, access: $access));
    }

    public function openScriptEditor(ProfileKey $profile): string
    {
        return $this->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
    }

    public function postScriptEditorSave(string $inbox, string $message, int $version): void
    {
        $this->asOwner(new PostChatMessageCommand($inbox, $message, editorSaveVersion: $version));
    }

    /**
     * Saves the script as the profile's next draft revision.
     */
    public function savedProfileDraft(ProfileKey $key, ScriptSource $source): self
    {
        $this->run(
            new SaveProfileDraftCommand($key, expectedRevision: ProfileDraftResolver::forProfileOrNew($key)->resolve()->revision, source: $source),
        );

        return $this;
    }

    public function savedProfileScript(ProfileKey $key, string $source): self
    {
        return $this->savedProfileDraft($key, new ScriptSource($source));
    }

    public function profileCalled(ProfileKey $key): Profile
    {
        return ProfileResolver::byKey($key)->one()->resolve();
    }

    public function profileDraftOf(ProfileKey $key): ProfileDraft
    {
        return ProfileDraftResolver::forProfile($key)->resolveOrThrow(FixtureRefused::missingAlias(
            'profile draft',
            $key->key,
            self::OWNER,
        ));
    }

    public function assertProfileActive(ProfileKey $key): self
    {
        Assert::assertTrue(
            ProfileResolver::hasCurrent($key)->resolve(),
            "The profile {$key->key} has no active revision.",
        );

        return $this;
    }
}
