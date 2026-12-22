<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\Option;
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
     * The choice for a dispatch; a model no driver runs, or an effort its driver lacks, is refused with the valid ones.
     */
    public static function of(
        DispatchAgentData $data,
        ProfileContract $profile,
        AccountProviderRegistry $providers,
    ): self {
        $model = $data->modelChoice()->getOrElse($profile->model);
        $driver = $data->modelChoice()->isDefined() ? self::driverOf($model, $providers) : $profile->driver;
        $keepsDriver = $driver->key() === $profile->driver->key();
        $effort = $data->effortChoice()->getOrElse($keepsDriver ? $profile->effort : $driver->defaultEffort()->key());

        if (! in_array($effort, $driver->effortKeys(), true)) {
            throw DelegationRefused::unknownEffort($effort, $driver->effortKeys());
        }

        return new self($driver, $model, $effort);
    }

    /**
     * The driver whose accounts run the model.
     */
    private static function driverOf(string $model, AccountProviderRegistry $providers): AccountProvider
    {
        $runs = static fn (AccountProvider $driver): bool => in_array($model, self::modelsOf($driver), true);
        $all = array_merge(...array_map(self::modelsOf(...), $providers->all()));

        return Option::fromValue(array_find($providers->all(), $runs))
            ->getOrThrow(DelegationRefused::unknownModel($model, $all));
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
