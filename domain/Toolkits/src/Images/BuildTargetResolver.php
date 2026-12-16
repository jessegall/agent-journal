<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\ImageKeyCalculator;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Sessions\Dto\ImagePart;
use App\Engine\Sessions\ProgramImages;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Dto\TargetChange;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Contracts\Cache\Repository;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Turns a profile's applied choice into the builds it needs, one per target: a target is observed from Docker outside
 * any transaction and kept, and a transaction only reads what was kept.
 */
final readonly class BuildTargetResolver
{
    private const string POLICY = 'checks/1';

    public function __construct(
        private ProgramImages $images,
        private DockerService $docker,
        private AccountProviderRegistry $providers,
        private InstalledToolkitCatalog $catalog,
        private ProfilesApi $profiles,
        private Repository $cache,
    ) {}

    /**
     * Asks Docker for the driver's target, building the driver's own image when it is not there yet, and keeps it for
     * the transactions that read it. Never called inside a transaction.
     */
    public function observe(string $providerKey): TargetObservation
    {
        $provider = $this->providers->of($providerKey);
        $image = $this->images->providerImage($provider);
        $machine = $this->docker->imageMachine();
        $target = BuildTargetData::from([
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'provider' => $providerKey,
            'providerDigest' => $image->key,
            'providerImage' => $image->digest,
            'renderer' => ImageKeyCalculator::RENDERER,
            'policy' => self::POLICY,
        ]);

        $this->cache->forever(self::cacheKeyOf($providerKey), $target->toArray());

        return TargetObservation::from([
            'generation' => $this->catalog->digest(),
            'target' => $target,
        ]);
    }

    /**
     * The driver's target as it was last observed, while its agent image is still the one observed then; none once the
     * agent image changed or is not built yet.
     *
     * @return Option<BuildTargetData>
     */
    public function currentTarget(AccountProvider $provider): Option
    {
        $digest = $this->images
            ->existingProviderImage($provider)
            ->map(static fn (ImagePart $image): string => $image->digest)
            ->getOrElse('');

        return $this->keptTarget($provider->key())
            ->filter(static fn (BuildTargetData $target): bool => $target->providerImage === $digest);
    }

    /**
     * Whether a profile event needs the profile's selection reconciled: it has one in use, and the profile is gone or
     * now runs on another driver than the one it was built for.
     */
    public function needsReconcile(string $profileId): bool
    {
        $selection = ToolkitSelection::query()->forProfile($profileId)->active()->option();
        $driver = $this->profiles->find($profileId)->map(static fn ($profile): string => $profile->program->key());

        return $selection->isDefined() && $driver->select($selection->get()->last_provider->getOrElse(''))->isEmpty();
    }

    /**
     * What reconciling the selection changes, from the profile as it is now and an observation of its target when one
     * came with the reconcile; an observation from another catalogue release than the installed one is left out.
     *
     * @param  ToolkitSelection  $selection
     * @param  Option<ProfileResource>  $profile
     * @param  Option<TargetObservation>  $observation
     * @return TargetChange
     */
    public function reconcile(ToolkitSelection $selection, Option $profile, Option $observation): TargetChange
    {
        if ($profile->isEmpty()) {
            return TargetChange::from([
                'isProfileGone' => true,
                'provider' => None::create(),
                'request' => None::create(),
                'observation' => None::create(),
            ]);
        }

        $providerKey = $profile->get()->program->key();
        $target = $this->targetOf($providerKey, $observation);
        $needsBuild = $selection->applied_keys !== [];
        $request = $target->flatMap(fn (BuildTargetData $known): Option => $this->requestFor($selection, $known));
        $observe = $this->observationFor($selection, $providerKey, $needsBuild && $target->isEmpty());

        return TargetChange::from([
            'isProfileGone' => false,
            'provider' => new Some($providerKey),
            'request' => $request,
            'observation' => $observe,
        ]);
    }

    /**
     * The driver's target: the one observed now when it is of the installed release and this driver, else the one
     * kept from an earlier observation; none while Docker has not shown it yet.
     *
     * @param  string  $providerKey
     * @param  Option<TargetObservation>  $observation
     * @return Option<BuildTargetData>
     */
    private function targetOf(string $providerKey, Option $observation): Option
    {
        $generation = $this->catalog->digest();
        $observed = $observation
            ->filter(static fn (TargetObservation $seen): bool => $seen->generation === $generation)
            ->map(static fn (TargetObservation $seen): BuildTargetData => $seen->target)
            ->filter(static fn (BuildTargetData $target): bool => $target->provider === $providerKey);

        return $observed->orElse($this->keptTarget($providerKey));
    }

    /**
     * The target kept from the driver's last observation.
     *
     * @return Option<BuildTargetData>
     */
    private function keptTarget(string $providerKey): Option
    {
        return Option::fromValue($this->cache->get(self::cacheKeyOf($providerKey)))
            ->map(static fn (array $kept): BuildTargetData => BuildTargetData::from($kept));
    }

    /**
     * The build the selection's applied choice needs for the target; none for an empty choice, which needs no build, or
     * when it exists.
     *
     * @return Option<BuildRequest>
     */
    private function requestFor(ToolkitSelection $selection, BuildTargetData $target): Option
    {
        $targetDigest = $target->digest();
        $exists = ToolkitBuild::query()
            ->forProfile($selection->profile_id)
            ->forChoice($selection->applied_version, $targetDigest)
            ->exists();

        if ($exists || $selection->applied_keys === []) {
            return None::create();
        }

        $choice = $selection->getChoicesNumbered($selection->applied_version)->sole();

        $request = BuildRequest::from([
            'profileId' => $selection->profile_id,
            'profileName' => $choice->profile_name,
            'choiceVersion' => $choice->number,
            'selectionDigest' => $choice->digest,
            'target' => $target,
            'targetDigest' => $targetDigest,
        ]);

        return new Some($request);
    }

    /**
     * The observation of the driver's target the selection waits for, when it does.
     *
     * @return Option<ObserveToolkitTarget>
     */
    private function observationFor(ToolkitSelection $selection, string $providerKey, bool $isWaiting): Option
    {
        if (! $isWaiting) {
            return None::create();
        }

        return new Some(new ObserveToolkitTarget($selection->profile_id, $providerKey));
    }

    /**
     * Where the driver's last observed target is kept.
     */
    private static function cacheKeyOf(string $providerKey): string
    {
        return "toolkits.target.{$providerKey}";
    }
}
