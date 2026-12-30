<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Exceptions\AgentChoiceRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The driver, model and effort a new agent runs on, with those it may take when that driver has no usage left.
 */
final readonly class AgentChoice
{
    /**
     * @param  AccountProvider  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  list<self>  $otherwise  one for each other driver, in the order they are taken
     */
    public function __construct(
        public AccountProvider $driver,
        public string $model,
        public string $effort,
        public array $otherwise = [],
    ) {}

    /**
     * This choice and those it may take instead, this one first.
     *
     * @return non-empty-list<self>
     */
    public function all(): array
    {
        return [new self($this->driver, $this->model, $this->effort), ...$this->otherwise];
    }

    /**
     * This choice and the others, without the one on the driver.
     *
     * @param  AccountProvider  $driver
     * @return list<self>
     */
    public function besides(AccountProvider $driver): array
    {
        return collect($this->all())
            ->reject(static fn (self $choice): bool => $choice->driver->equals($driver))
            ->values()
            ->all();
    }

    /**
     * The one of this choice and the others that runs on the driver.
     *
     * @param  AccountProvider  $driver
     * @return Option<self>
     */
    public function on(AccountProvider $driver): Option
    {
        return Option::fromValue(
            array_find($this->all(), static fn (self $choice): bool => $choice->driver->equals($driver)),
        );
    }

    /**
     * This choice with what was chosen in its place; a chosen driver or model leaves no other to take. A provider that is
     * not there, a model it does not run and an effort it lacks are refused.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  list<AccountProvider>  $offered  the drivers the user has, which a refusal names
     * @param  Option<string>  $provider
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @return self
     */
    public function with(
        AccountProviderRegistry $providers,
        array $offered,
        Option $provider = new None(),
        Option $model = new None(),
        Option $effort = new None(),
    ): self {
        $named = $offered === [] ? $providers->all() : $offered;
        $driver = $this->driverOf($providers, $named, $provider, $model);
        $base = $this->on($driver)->getOrCall(static fn (): self => self::firstOf($driver));
        $chosenEffort = $effort->getOrElse($base->effort);

        if (! in_array($chosenEffort, $driver->models()->effortKeys(), true)) {
            throw AgentChoiceRefused::unknownEffort($chosenEffort, $driver->models()->effortKeys());
        }

        $isNamed = $provider->isDefined() || $model->isDefined();
        $chosenModel = $driver->models()->currentNameOf($model->getOrElse($base->model));

        $otherwise = $this->otherChoices($isNamed, $effort);

        return new self($driver, $chosenModel, $chosenEffort, $otherwise);
    }

    /**
     * The first model and the usual effort of a driver nothing was set for.
     */
    private static function firstOf(AccountProvider $driver): self
    {
        return new self($driver, self::modelsOf($driver)[0], $driver->models()->defaultEffortKey());
    }

    /**
     * The choice on the effort, when its driver has it.
     *
     * @param  self  $choice
     * @param  Option<string>  $effort
     * @return self
     */
    private static function withEffort(self $choice, Option $effort = new None()): self
    {
        $offered = $effort->filter(
            static fn (string $key): bool => in_array($key, $choice->driver->models()->effortKeys(), true),
        );

        return new self($choice->driver, $choice->model, $offered->getOrElse($choice->effort));
    }

    /**
     * The provider that was named, or else the one that runs the chosen model: that of this choice when it does, and
     * never a guess between others. That of this choice when neither was chosen.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  list<AccountProvider>  $offered
     * @param  Option<string>  $provider
     * @param  Option<string>  $model
     * @return AccountProvider
     */
    private function driverOf(
        AccountProviderRegistry $providers,
        array $offered,
        Option $provider = new None(),
        Option $model = new None(),
    ): AccountProvider {
        foreach ($provider as $key) {
            $named = self::providerOf($key, $providers, $offered);

            foreach ($model as $modelKey) {
                self::runnersOf($modelKey, [$named]);
            }

            return $named;
        }

        return $model
            ->map($this->runnerOf(?, $providers, $offered))
            ->getOrElse($this->driver);
    }

    /**
     * The provider stored under the key.
     *
     * @param  string  $key
     * @param  AccountProviderRegistry  $providers
     * @param  list<AccountProvider>  $offered
     * @return AccountProvider
     */
    private static function providerOf(string $key, AccountProviderRegistry $providers, array $offered): AccountProvider
    {
        if (! in_array($key, $providers->keys(), true)) {
            throw AgentChoiceRefused::unknownProvider($key, self::keysOf($offered));
        }

        return $providers->of($key);
    }

    /**
     * The provider that runs the model: that of this choice when it does, or else the only one, one the user has before
     * any other.
     *
     * @param  string  $model
     * @param  AccountProviderRegistry  $providers
     * @param  list<AccountProvider>  $offered
     * @return AccountProvider
     */
    private function runnerOf(string $model, AccountProviderRegistry $providers, array $offered): AccountProvider
    {
        $all = self::runnersOf($model, $providers->all(), $offered);

        $held = array_values(
            array_filter($all, static fn (AccountProvider $one): bool => self::isAmong($one, $offered)),
        );

        $runners = $held === [] ? $all : $held;
        $own = array_find($all, $this->driver->equals(...));
        $isGuess = $own === null && count($runners) > 1;

        if ($isGuess) {
            throw AgentChoiceRefused::ambiguousModel($model, self::keysOf($runners));
        }

        return $own ?? $runners[0];
    }

    /**
     * The keys of the providers.
     *
     * @param  list<AccountProvider>  $providers
     * @return list<string>
     */
    private static function keysOf(array $providers): array
    {
        return array_map(static fn (AccountProvider $provider): string => $provider->key(), $providers);
    }

    /**
     * Whether the provider is one of those.
     *
     * @param  AccountProvider  $provider
     * @param  list<AccountProvider>  $providers
     * @return bool
     */
    private static function isAmong(AccountProvider $provider, array $providers): bool
    {
        return array_any($providers, $provider->equals(...));
    }

    /**
     * Those of the providers that run the model, at least one.
     *
     * @param  string  $model
     * @param  list<AccountProvider>  $providers
     * @param  list<AccountProvider>  $named  the providers whose models a refusal names; those searched when left out
     * @return non-empty-list<AccountProvider>
     */
    private static function runnersOf(string $model, array $providers, array $named = []): array
    {
        $runners = array_values(array_filter(
            $providers,
            static fn (AccountProvider $provider): bool => $provider->models()->has($model),
        ));

        if ($runners === []) {
            $listed = $named === [] ? $providers : $named;

            throw AgentChoiceRefused::unknownModel($model, array_merge(...array_map(self::modelsOf(...), $listed)));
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
        return array_map(static fn (DriverModel $model): string => $model->key(), $driver->models()->all());
    }

    /**
     * The other choices at the effort, unless one was named.
     *
     * @param  bool  $isNamed
     * @param  Option<string>  $effort
     * @return list<self>
     */
    private function otherChoices(bool $isNamed, Option $effort = new None()): array
    {
        if ($isNamed) {
            return [];
        }

        return array_map(self::withEffort(?, $effort), $this->otherwise);
    }
}
