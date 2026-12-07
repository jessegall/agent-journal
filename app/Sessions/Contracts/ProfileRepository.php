<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Messages\Enums\ReaderAction;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ProfileResource;
use App\Skills\Support\ProfileSkillChoiceList;
use App\Skills\Enums\SkillAccess;
use Illuminate\Support\Collection;
use App\Sessions\Exceptions\ProfileRetired;

/**
 * Reads the current revision of a profile by its stable key.
 */
interface ProfileRepository
{
    /**
     * @throws ProfileMissing when no current profile has this key
     */
    public function snapshotFor(ProfileKey $key): ProfileSnapshot;

    /**
     * The profile's revision with this number, retired or not, as a start recorded it.
     *
     * @throws ProfileMissing when no profile has this key
     */
    public function snapshotAt(ProfileKey $key, int $revision): ProfileSnapshot;

    /**
     * Whether a profile with the key exists.
     */
    public function has(ProfileKey $key): bool;

    public function keyOf(string $recordId): string|null;

    public function isRevisionRetired(ProfileKey $key, int $revision): bool;

    public function messageWork(ProfileKey $key, int $revision): ReaderAction;

    /** @return array<string, SkillAccess> */
    public function skillAccesses(ProfileKey $key): array;

    /** @return list<ProfileSkillChoiceList> */
    public function skillChoices(int $limit): array;

    /** @return list<ProfileResource> */
    public function currentProfiles(): array;

    /** @return Collection<int, ProfileResource> */
    public function startableMainProfiles(): Collection;

    /**
     * A start's pinned revision, refused when the profile is no longer admitted; a pin older than the current
     * revision stays valid, and the current revision never replaces it.
     *
     * @throws ProfileRetired
     * @throws ProfileMissing
     */
    public function admittedPin(ProfileKey $key, int $revision): ProfileSnapshot;
}
