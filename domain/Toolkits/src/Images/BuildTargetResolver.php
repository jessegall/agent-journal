<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\ImageKeyCalculator;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\Sessions\ProgramImageStore;
use Domain\Profiles\ProfilesApi;
use Domain\Toolkits\Catalog\InstalledCatalogueReader;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Contracts\Cache\Repository;

/**
 * The target a driver's toolkit builds are for: observed from Docker outside any transaction and kept, and a
 * transaction only reads what was kept.
 */
final readonly class BuildTargetResolver
{
    /**
     * The policy.
     */
    private const string POLICY = 'checks/1';

    public function __construct(
        private ProgramImageStore $images,
        private DockerService $docker,
        private AccountProviderRegistry $providers,
        private InstalledCatalogueReader $catalogue,
        private ProfilesApi $profiles,
        private Repository $cache,
    ) {}

    /**
     * Requests the driver's target from Docker, building the driver's own image when it is not there yet, and keeps it
     * for the transactions that read it. Never called inside a transaction.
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

        return TargetObservation::from(['generation' => $this->catalogue->digest(), 'target' => $target]);
    }

    /**
     * The driver's target as it was last observed, while its agent image is still the one observed then; none once the
     * agent image changed or is not built yet.
     *
     * @param  AccountProvider  $provider
     * @return Option<BuildTargetData>
     */
    public function currentTarget(AccountProvider $provider): Option
    {
        $digest = $this->images
            ->existingProviderImage($provider)
            ->map(static fn (SourceImage $image): string => $image->digest);

        return $this->keptTarget($provider->key())
            ->filter(static fn (BuildTargetData $target): bool => $digest->select($target->providerImage)->isDefined());
    }

    /**
     * Whether a profile event needs the profile's selection reconciled: it has one in use, and the profile is gone or
     * now runs on another driver than the one it was built for.
     */
    public function needsReconcile(string $profileId): bool
    {
        $selection = ToolkitSelection::query()->forProfile($profileId)->active()->option();
        $driver = $this->profiles->find($profileId)->map(static fn ($profile): string => $profile->program->key());
        $lastProvider = $selection->flatMap(static fn (ToolkitSelection $found): Option => $found->last_provider);
        $isOnBuiltDriver = $driver->isDefined() && $driver->isSameAs($lastProvider);

        return $selection->isDefined() && ! $isOnBuiltDriver;
    }

    /**
     * The driver's target: the one observed now when it is of the installed release and this driver, else the one
     * kept from an earlier observation; none while Docker has not shown it yet. A handler reads it once, before it
     * decides anything with it.
     *
     * @param  string  $providerKey
     * @param  Option<TargetObservation>  $observation
     * @return Option<BuildTargetData>
     */
    public function targetOf(string $providerKey, Option $observation = new None()): Option
    {
        $generation = $this->catalogue->digest();

        $observed = $observation
            ->filter(static fn (TargetObservation $seen): bool => $seen->generation === $generation)
            ->map(static fn (TargetObservation $seen): BuildTargetData => $seen->target)
            ->filter(static fn (BuildTargetData $target): bool => $target->provider === $providerKey);

        return $observed->orElse($this->keptTarget($providerKey));
    }

    /**
     * The target kept from the driver's last observation.
     *
     * @param  string  $providerKey
     * @return Option<BuildTargetData>
     */
    private function keptTarget(string $providerKey): Option
    {
        return Option::fromValue($this->cache->get(self::cacheKeyOf($providerKey)))
            ->map(BuildTargetData::from(?));
    }

    /**
     * Where the driver's last observed target is kept.
     */
    private static function cacheKeyOf(string $providerKey): string
    {
        return "toolkits.target.{$providerKey}";
    }
}
