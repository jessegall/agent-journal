<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\ImageKeyCalculator;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverImageResolver;
use App\Engine\Sessions\Dto\SourceImage;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Dto\TargetObservation;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Arr;

/**
 * The target a driver's toolkit builds are for: observed from Docker outside any transaction and kept, and a
 * transaction only reads what was kept.
 */
final readonly class BuildTargetResolver
{
    private const string POLICY = 'checks/1';

    /**
     * The most observations kept for a driver, as an update observes its new image while the release before still
     * reads its own.
     */
    private const int KEPT_LIMIT = 3;

    public function __construct(
        private DriverImageResolver $images,
        private DockerService $docker,
        private AccountProviderRegistry $providers,
        private InstalledCatalogueReader $catalogue,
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

        $others = Arr::except($this->keptTargets($providerKey), $image->digest);

        $kept = [
            ...$others,
            $image->digest => $target->toArray(),
        ];

        $latest = array_slice($kept, -self::KEPT_LIMIT, preserve_keys: true);

        $this->cache->forever(self::cacheKeyOf($providerKey), $latest);

        return new TargetObservation($this->catalogue->digest(), $target);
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

        $kept = $this->keptTargets($provider->key());

        return $digest->flatMap(static fn (string $found): Option => Option::fromValue($kept[$found] ?? null))
            ->map(BuildTargetData::from(?));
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
        return Option::fromValue(array_last($this->keptTargets($providerKey)))
            ->map(BuildTargetData::from(?));
    }

    /**
     * The targets kept of the driver's observations, the latest last.
     *
     * @param  string  $providerKey
     * @return array<string, array<string, string>> each target by the digest of its provider image
     */
    private function keptTargets(string $providerKey): array
    {
        return $this->cache->get(self::cacheKeyOf($providerKey), []);
    }

    /**
     * Where the driver's last observed target is kept.
     */
    private static function cacheKeyOf(string $providerKey): string
    {
        return "toolkits.targets.{$providerKey}";
    }
}
