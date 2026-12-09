<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Access\BuiltInAuthorizationCatalogue;
use App\Access\Contracts\PolicyCatalogue;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\ProfileProvenance;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Data\ProfileStartPolicy;
use App\Sessions\Data\StartableProfileData;
use App\Sessions\Data\StopConditionList;
use App\Sessions\Dtos\ProfileContent;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;
use Illuminate\Support\Collection;

/** The built-in profiles can start even when no stored profiles are available; only the main agent is listed. */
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
        if ($this->isRevisionRetired($key, $revision)) {
            throw ProfileMissing::for($key);
        }

        $base = ProfileBase::of($key);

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
        $keys = array_map(self::keyOf(...), ProfileBase::every());

        return array_any($keys, $key->equals(...));
    }

    public function isRevisionRetired(StartProfileKey $key, int $revision): bool
    {
        return ! $this->has($key) || $revision !== self::REVISION;
    }

    /** @return list<StartableProfileData> */
    public function currentProfiles(): array
    {
        $base = ProfileBase::agent();

        return [new StartableProfileData($base->key, $base->label, $base->description)];
    }

    /** @return Collection<int, StartableProfileData> */
    public function startableMainProfiles(): Collection
    {
        return new Collection($this->currentProfiles());
    }

    private static function keyOf(ProfileBase $base): StartProfileKey
    {
        return $base->key;
    }
}
