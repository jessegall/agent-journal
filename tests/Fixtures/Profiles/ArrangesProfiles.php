<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Agents\Models\Agent;
use App\Domains\DomainRegistry;
use App\Sessions\Contracts\SessionRevisionRevoked;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use Domain\Chat\Commands\PostChatMessage\PostChatMessageCommand;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Domain\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Events\ProfileRevisionRevoked;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Resolvers\CurrentProfileResolver;
use Domain\Profiles\Resolvers\InUseProfileResolver;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorAgentResolver;
use PhpOption\Option;
use PHPUnit\Framework\Assert;
use Tests\Support\Seeding\Exceptions\FixtureRefused;

/**
 * The journal's profiles as a test needs them: the built-in ones installed only when the test asks, with the host's
 * authority, and drafts and activations through the profile commands, read back as their saved revision.
 */
trait ArrangesProfiles
{
    /**
     * Installs the built-in profiles as the host does at its start; without the Profiles domain core's own built-in
     * profiles start, and nothing is installed.
     */
    public function installProfiles(): self
    {
        $domains = $this->app->make(DomainRegistry::class);
        $isProfilesDomainBooted = $domains->ownerOfClass(ProfilesDomain::class)->isDefined();

        if ($isProfilesDomainBooted && ! $this->hasBuiltInProfiles) {
            $this->asSystem(new InstallBuiltInProfilesCommand(),
                'built-in profiles',
            );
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
        $expectation = DraftExpectation::fromOptions(array_values($versions));

        return $this->activatedProfile($proposal, $expectation);
    }

    public function retireProfile(StartProfileKey $key): void
    {
        $this->asOwner(new RevokeProfilesCommand([$key]));
    }

    public function revokedProfileRevision(
        StartProfileKey $key,
        int $revision,
        string $reference,
    ): SessionRevisionRevoked {
        return new ProfileRevisionRevoked($key, $revision, $reference);
    }

    /** @return list<string> */
    public function activeProfileKeys(): array
    {
        $profiles = CurrentProfileResolver::all()->resolve();
        $keys = [];

        foreach ($profiles as $profile) {
            $keys[] = $profile->key->key;
        }

        return $keys;
    }

    public function listedProfileCount(): int
    {
        return Profile::query()->listed()->count();
    }

    public function setProfileSkillAccess(StartProfileKey $profile, string $skill, SkillAccess $access): void
    {
        $this->asOwner(new SetProfileSkillAccessCommand($profile, skill: $skill, access: $access));
    }

    public function openScriptEditor(StartProfileKey $profile): string
    {
        return $this->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
    }

    public function scriptEditorOf(StartProfileKey $profile): Agent
    {
        $owner = $this->ownerUser();

        return ScriptEditorAgentResolver::forSource($profile->key, $owner->id)->resolve()->get();
    }

    public function scriptEditorBinding(Agent $editor, string $bindingId): ScriptEditorBinding
    {
        $binding = $editor->scriptEditorBindings()->findOrFail($bindingId);
        Assert::assertInstanceOf(ScriptEditorBinding::class, $binding);

        return $binding;
    }

    public function postScriptEditorSave(string $inbox, string $message, int $version): void
    {
        $this->asOwner(new PostChatMessageCommand($inbox, $message, editorSaveVersion: $version));
    }

    /**
     * Saves the script as the profile's next draft revision.
     */
    public function savedProfileDraft(StartProfileKey $key, ScriptSource $source): self
    {
        $expectedRevision = WorkingDraftResolver::of($key)->resolve()->revision;
        $this->run(
            new SaveProfileDraftCommand(
                $key,
                expectedRevision: $expectedRevision,
                source: $source,
            ),
        );

        return $this;
    }

    public function savedProfileScript(StartProfileKey $key, string $source): self
    {
        return $this->savedProfileDraft($key, new ScriptSource($source));
    }

    public function profileCalled(StartProfileKey $key): Profile
    {
        return KeyedProfileResolver::withKey($key)->resolve();
    }

    public function profileDraftOf(StartProfileKey $key): ProfileDraft
    {
        $draft = ProfileDraft::query()->ofProfile($key)->with('currentRevision')->first();

        return Option::fromValue($draft)->getOrThrow(FixtureRefused::missingAlias(
            'profile draft',
            $key->key,
            self::OWNER,
        ));
    }

    public function assertProfileActive(StartProfileKey $key): self
    {
        $condition = InUseProfileResolver::withKey($key)->resolve();
        Assert::assertTrue(
            $condition,
            "The profile {$key->key} has no active revision.",
        );

        return $this;
    }
}
