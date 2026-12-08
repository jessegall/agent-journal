<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Agents\Resources\ProfileResource;
use App\Messages\Enums\ReaderAction;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Contracts\ProfileSettingsReader;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Exceptions\ProfileRetired;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Support\SkillAccessesOfProfile;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Resolvers\CurrentProfileResolver;
use Domain\Profiles\Resolvers\InUseProfileResolver;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Dtos\CompiledSource;
use Illuminate\Support\Collection;

/**
 * Reads profiles from their stored revisions: the current revision of a profile that is not retired.
 */
final readonly class StoredAgentProfileReader implements AgentProfileReader, ProfileScriptReader, ProfileSettingsReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

    ) {}

    public function snapshotFor(StartProfileKey $key): ProfileSnapshot
    {
        $profile = $this->admitted($key);
        $profile->assertHasRevision();
        $profileRevision = $profile->currentRevision;

        return $profileRevision->snapshot($key);
    }

    public function snapshotAt(StartProfileKey $key, int $revision): ProfileSnapshot
    {
        $profileRevision = $this->revisionAt($key, $revision);

        return $profileRevision->snapshot($key);
    }

    public function scriptAt(StartProfileKey $key, int $revision): CompiledSource
    {
        return $this->revisionAt($key, $revision)->script;
    }

    public function admittedPin(StartProfileKey $key, int $revision): ProfileSnapshot
    {
        $profile = $this->admitted($key);

        $profileRevision = $profile->revisions()->atRevision($revision)->firstOrFail();

        return $profileRevision->snapshot($key);
    }

    public function has(StartProfileKey $key): bool
    {
        return InUseProfileResolver::withKey($key)->resolve();
    }

    public function keyOf(string $recordId): string|null
    {
        $profile = ProfileResolver::option($recordId)->resolve();

        return $profile->map(static fn (Profile $record) => $record->key->key)->getOrElse(null);
    }

    public function isRevisionRetired(StartProfileKey $key, int $revision): bool
    {
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        return $profile->isRevisionRetired($revision);
    }

    public function messageWork(StartProfileKey $key, int $revision): ReaderAction
    {
        return $this->revisionAt($key, $revision)->message_work ?? ReaderAction::Participate;
    }

    /** @return array<string, SkillAccess> */
    public function skillAccesses(StartProfileKey $key): array
    {
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        return $profile->skillAccessByKey();
    }

    /** @return list<SkillAccessesOfProfile> */
    public function skillChoices(int $limit): array
    {
        $profiles = $this->profile->listed($limit)->many()->resolve();
        $choices = $profiles->map($this->skillChoicesOf(...));

        return [...$choices];
    }

    private function skillChoicesOf(Profile $profile): SkillAccessesOfProfile
    {
        $resource = $profile->asResource();

        return new SkillAccessesOfProfile($resource, $profile->skillAccessByKey());
    }

    /** @return list<ProfileResource> */
    public function currentProfiles(): array
    {
        $profiles = CurrentProfileResolver::all()->resolve();
        $resources = $profiles->map(fn (Profile $profile) => $profile->asResource());

        return [...$resources];
    }

    /** @return Collection<int, ProfileResource> */
    public function startableMainProfiles(): Collection
    {
        $profiles = CurrentProfileResolver::all()->resolve();

        return $profiles->map($this->startable(...))->filter()->values();
    }

    private function startable(Profile $profile): ProfileResource|null
    {
        $snapshot = $this->snapshotFor($profile->key);

        if ($this->hasUnavailableProfile($snapshot)) {
            return null;
        }

        return new ProfileResource($profile->key, $profile->label, $profile->description, $snapshot->driverDefaults);
    }

    /**
     * One numbered revision of a profile, retired or not.
     */
    private function revisionAt(StartProfileKey $key, int $revision): ProfileRevision
    {
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        return $profile->revisions()->atRevision($revision)->firstOrFail();
    }

    /**
     * @throws ProfileRetired
     */
    private function admitted(StartProfileKey $key): Profile
    {
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        if ($profile->isRetired()) {
            throw ProfileRetired::for($key);
        }

        return $profile;
    }

    private function hasUnavailableProfile(ProfileSnapshot $snapshot): bool
    {
        return ! $snapshot->isAttachable() || $snapshot->base->isScriptEditor();
    }
}
