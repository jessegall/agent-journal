<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Data\StartableProfileData;
use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Exceptions\ProfileRetired;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Illuminate\Support\Collection;

/**
 * Gives an agent the configuration of its selected start profile, current or pinned to a saved revision.
 *
 * @deprecated
 */
interface AgentProfileReader
{
    /**
     * @throws ProfileMissing when no current profile has this key
     * @throws ProfileRetired when the profile is retired
     */
    public function snapshotFor(StartProfileKey $key): ProfileSnapshot;

    /**
     * The profile's revision with this number, retired or not, as a start recorded it.
     *
     * @throws ProfileMissing when no profile has this key
     */
    public function snapshotAt(StartProfileKey $key, int $revision): ProfileSnapshot;

    /**
     * Whether a profile with the key exists.
     */
    public function has(StartProfileKey $key): bool;

    /** Whether the named profile revision has been retired. */
    public function isRevisionRetired(StartProfileKey $key, int $revision): bool;

    /** @return list<StartableProfileData> */
    public function currentProfiles(): array;

    /** @return Collection<int, StartableProfileData> */
    public function startableMainProfiles(): Collection;

    /**
     * A start's pinned revision, refused when the profile is no longer admitted; a pin older than the current
     * revision stays valid, and the current revision never replaces it.
     *
     * @throws ProfileRetired
     * @throws ProfileMissing
     */
    public function admittedPin(StartProfileKey $key, int $revision): ProfileSnapshot;
}
