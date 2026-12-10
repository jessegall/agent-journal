<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions;

use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Data\StartableProfileData;
use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Illuminate\Support\Collection;

/**
 * The profile reader while no profile is kept: no key names a profile, and every agent starts without one.
 *
 * @deprecated
 */
final readonly class NoAgentProfileReader implements AgentProfileReader
{
    public function snapshotFor(StartProfileKey $key): ProfileSnapshot
    {
        throw ProfileMissing::for($key);
    }

    public function snapshotAt(StartProfileKey $key, int $revision): ProfileSnapshot
    {
        throw ProfileMissing::for($key);
    }

    public function admittedPin(StartProfileKey $key, int $revision): ProfileSnapshot
    {
        throw ProfileMissing::for($key);
    }

    public function has(StartProfileKey $key): bool
    {
        return false;
    }

    public function isRevisionRetired(StartProfileKey $key, int $revision): bool
    {
        return true;
    }

    /** @return list<StartableProfileData> */
    public function currentProfiles(): array
    {
        return [];
    }

    /** @return Collection<int, StartableProfileData> */
    public function startableMainProfiles(): Collection
    {
        return new Collection();
    }
}
