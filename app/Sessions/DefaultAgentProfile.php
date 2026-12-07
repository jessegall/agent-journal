<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Access\BuiltInAuthorizationCatalogue;
use App\Access\Contracts\PolicyCatalogue;
use App\Agents\Resources\ProfileResource;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\ProfileProvenance;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Data\ProfileStartPolicy;
use App\Sessions\Data\StopConditionList;
use App\Sessions\Dtos\ProfileContent;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;
use Illuminate\Support\Collection;

/** The built-in main agent can start even when no stored profiles are available. */
final readonly class DefaultAgentProfile implements AgentProfileReader
{
    private const int REVISION = 0;

    public function __construct(private PolicyCatalogue $policies) {}

    public function snapshotFor(StartProfileKey $key): ProfileSnapshot
    {
        return $this->snapshotAt($key, self::REVISION);
    }

    public function snapshotAt(StartProfileKey $key, int $revision): ProfileSnapshot
    {
        $base = ProfileBase::agent();

        if ($this->hasDifferentBaseRevision($key, $base, $revision)) {
            throw ProfileMissing::for($key);
        }

        $start = $this->defaultStart($base);
        $authority = BuiltInAuthorizationCatalogue::for($base, $this->policies->grantable());
        $content = new ProfileContent($base, '', $base->tier, $start, $authority);

        return new ProfileSnapshot($key, self::REVISION, $content);
    }

    private function defaultStart(ProfileBase $base): ProfileStartPolicy
    {
        $runtime = new ExecutionPolicy($base->executionMode, null, $base->containedBudgets, [], $base->isAttachable());
        $origin = new ProfileProvenance(hash('sha256', $base->key->key), []);
        $access = $base->defaultAccess();
        $conditions = new StopConditionList($base->defaultStopConditions());

        return new ProfileStartPolicy(null, $access, $conditions, $runtime, $origin);
    }

    public function admittedPin(StartProfileKey $key, int $revision): ProfileSnapshot
    {
        return $this->snapshotAt($key, $revision);
    }

    public function has(StartProfileKey $key): bool
    {
        return $key->equals(ProfileBase::agent()->key);
    }

    public function isRevisionRetired(StartProfileKey $key, int $revision): bool
    {
        return ! $this->has($key) || $revision !== self::REVISION;
    }

    /** @return list<ProfileResource> */
    public function currentProfiles(): array
    {
        $base = ProfileBase::agent();

        return [new ProfileResource($base->key, $base->label, $base->description)];
    }

    /** @return Collection<int, ProfileResource> */
    public function startableMainProfiles(): Collection
    {
        return new Collection($this->currentProfiles());
    }

    private function hasDifferentBaseRevision(
        \App\Sessions\Support\StartProfileKey $key,
        \App\Sessions\Data\ProfileBase $base,
        int $revision,
    ): bool
    {
        return ! $key->equals($base->key) || $revision !== self::REVISION;
    }
}
