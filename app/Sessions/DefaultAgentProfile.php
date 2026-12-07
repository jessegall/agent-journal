<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Access\Contracts\PolicyCatalogue;
use App\Messages\Enums\ReaderAction;
use App\Profiles\BuiltInAuthorizationCatalogue;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileProvenance;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Data\ProfileStartPolicy;
use App\Profiles\Dtos\ProfileContent;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ProfileResource;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\StopConditionList;
use Illuminate\Support\Collection;

/** The built-in main agent can start even when no stored profiles are available. */
final readonly class DefaultAgentProfile implements ProfileRepository
{
    private const int REVISION = 0;

    public function __construct(private PolicyCatalogue $policies) {}

    public function snapshotFor(ProfileKey $key): ProfileSnapshot
    {
        return $this->snapshotAt($key, self::REVISION);
    }

    public function snapshotAt(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $base = ProfileBase::agent();

        if (! $key->equals($base->key) || $revision !== self::REVISION) {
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

    public function admittedPin(ProfileKey $key, int $revision): ProfileSnapshot
    {
        return $this->snapshotAt($key, $revision);
    }

    public function has(ProfileKey $key): bool
    {
        return $key->equals(ProfileBase::agent()->key);
    }

    public function keyOf(string $recordId): string|null
    {
        return null;
    }

    public function isRevisionRetired(ProfileKey $key, int $revision): bool
    {
        return ! $this->has($key) || $revision !== self::REVISION;
    }

    public function messageWork(ProfileKey $key, int $revision): ReaderAction
    {
        return ReaderAction::Participate;
    }

    /** @return Collection<int, ProfileResource> */
    public function startableMainProfiles(): Collection
    {
        $base = ProfileBase::agent();
        $profile = new ProfileResource($base->key, $base->label, $base->description);

        return new Collection([$profile]);
    }
}
