<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Profiles\Contracts\ProfileContract;

/**
 * The driver, model and effort a subagent runs on: those the parent chose, or else the profile's.
 */
final readonly class AgentChoice
{
    public function __construct(
        public AccountProvider $driver,
        public string $model,
        public string $effort,
    ) {}

    /**
     * The choice for a dispatch; a provider that is not there, a model it does not run, or an effort it lacks, is refused
     * with the valid ones.
     */
    public static function of(
        DispatchAgentData $data,
        ProfileContract $profile,
        AccountProviderRegistry $providers,
    ): self {
        $driver = self::driverOf($data, $profile, $providers);
        $keepsDriver = $driver->equals($profile->driver);

        $model = $data->modelChoice()->getOrElse($keepsDriver ? $profile->model : self::modelsOf($driver)[0]);
        $effort = $data->effortChoice()->getOrElse($keepsDriver ? $profile->effort : $driver->defaultEffort()->key());

        if (! in_array($effort, $driver->effortKeys(), true)) {
            throw DelegationRefused::unknownEffort($effort, $driver->effortKeys());
        }

        return new self($driver, $model, $effort);
    }

    /**
     * The provider the parent named, or else the one that runs the model it chose: the profile's when that does, and
     * never a guess between others. The profile's for a parent that chose neither.
     */
    private static function driverOf(
        DispatchAgentData $data,
        ProfileContract $profile,
        AccountProviderRegistry $providers,
    ): AccountProvider {
        foreach ($data->providerChoice() as $key) {
            $named = self::providerOf($key, $providers);

            foreach ($data->modelChoice() as $model) {
                self::runnersOf($model, [$named]);
            }

            return $named;
        }

        foreach ($data->modelChoice() as $model) {
            return self::runnerOf($model, $profile, $providers);
        }

        return $profile->driver;
    }

    /**
     * The provider stored under the key.
     */
    private static function providerOf(string $key, AccountProviderRegistry $providers): AccountProvider
    {
        if (! in_array($key, $providers->keys(), true)) {
            throw DelegationRefused::unknownProvider($key, $providers->keys());
        }

        return $providers->of($key);
    }

    /**
     * The provider that runs the model: the profile's when it does, or else the only one.
     */
    private static function runnerOf(
        string $model,
        ProfileContract $profile,
        AccountProviderRegistry $providers,
    ): AccountProvider {
        $runners = self::runnersOf($model, $providers->all());
        $own = array_find($runners, $profile->driver->equals(...));
        $isGuess = $own === null && count($runners) > 1;

        if ($isGuess) {
            $keys = array_map(static fn (AccountProvider $runner): string => $runner->key(), $runners);

            throw DelegationRefused::ambiguousModel($model, $keys);
        }

        return $own ?? $runners[0];
    }

    /**
     * Those of the providers that run the model, at least one.
     *
     * @param  string  $model
     * @param  list<AccountProvider>  $providers
     * @return non-empty-list<AccountProvider>
     */
    private static function runnersOf(string $model, array $providers): array
    {
        $runners = array_values(array_filter(
            $providers,
            static fn (AccountProvider $provider): bool => in_array($model, self::modelsOf($provider), true),
        ));

        if ($runners === []) {
            throw DelegationRefused::unknownModel($model, array_merge(...array_map(self::modelsOf(...), $providers)));
        }

        return $runners;
    }

    /**
     * The names of the models the driver offers.
     *
     * @param  AccountProvider  $driver
     * @return list<string>
     */
    private static function modelsOf(AccountProvider $driver): array
    {
        return array_map(static fn (DriverModel $model): string => (string) $model->value, $driver->models());
    }
}
