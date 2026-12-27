<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Exceptions\AgentChoiceRefused;

/**
 * The driver, model and effort a new agent runs on.
 */
final readonly class AgentChoice
{
    public function __construct(
        public AccountProvider $driver,
        public string $model,
        public string $effort,
    ) {}

    /**
     * This choice with what was chosen in its place. Another driver brings its own first model and effort where none was
     * chosen. A provider that is not there, a model it does not run and an effort it lacks are refused.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  Option<string>  $provider
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @return self
     */
    public function with(
        AccountProviderRegistry $providers,
        Option $provider = new None(),
        Option $model = new None(),
        Option $effort = new None(),
    ): self {
        $driver = $this->driverOf($providers, $provider, $model);

        if ($driver->equals($this->driver)) {
            $chosenModel = $model->getOrElse($this->model);
            $chosenEffort = $effort->getOrElse($this->effort);
        } else {
            $chosenModel = $model->getOrElse(self::modelsOf($driver)[0]);
            $chosenEffort = $effort->getOrElse($driver->models()->defaultEffort()->key());
        }

        if (! in_array($chosenEffort, $driver->models()->effortKeys(), true)) {
            throw AgentChoiceRefused::unknownEffort($chosenEffort, $driver->models()->effortKeys());
        }

        return new self($driver, $driver->models()->currentNameOf($chosenModel), $chosenEffort);
    }

    /**
     * The selected settings for a child agent with this role.
     */
    public function startOptions(string $role, bool $isWriter): AgentStartOptions
    {
        return new AgentStartOptions($this->driver, $this->model, $this->effort, $role, $isWriter);
    }

    /**
     * The selected settings for an agent in a separate copy on a connected machine.
     *
     * @param  string  $name
     * @param  RunOrigin  $origin
     * @param  string  $role
     * @param  Option<string>  $commit
     * @param  Option<string>  $project
     * @return MachineAgentStart
     */
    public function onMachine(
        string $name,
        RunOrigin $origin,
        string $role,
        Option $commit = new None(),
        Option $project = new None(),
    ): MachineAgentStart {
        return new MachineAgentStart($name, $origin, $this->startOptions($role, true), $commit, $project);
    }

    /**
     * The provider that was named, or else the one that runs the chosen model: that of this choice when it does, and
     * never a guess between others. That of this choice when neither was chosen.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  Option<string>  $provider
     * @param  Option<string>  $model
     * @return AccountProvider
     */
    private function driverOf(AccountProviderRegistry $providers, Option $provider, Option $model): AccountProvider
    {
        foreach ($provider as $key) {
            $named = self::providerOf($key, $providers);

            foreach ($model as $modelKey) {
                self::runnersOf($modelKey, [$named]);
            }

            return $named;
        }

        return $model
            ->map($this->runnerOf(?, $providers))
            ->getOrElse($this->driver);
    }

    /**
     * The provider stored under the key.
     */
    private static function providerOf(string $key, AccountProviderRegistry $providers): AccountProvider
    {
        if (! in_array($key, $providers->keys(), true)) {
            throw AgentChoiceRefused::unknownProvider($key, $providers->keys());
        }

        return $providers->of($key);
    }

    /**
     * The provider that runs the model: that of this choice when it does, or else the only one.
     */
    private function runnerOf(string $model, AccountProviderRegistry $providers): AccountProvider
    {
        $runners = self::runnersOf($model, $providers->all());
        $own = array_find($runners, $this->driver->equals(...));
        $isGuess = $own === null && count($runners) > 1;

        if ($isGuess) {
            $keys = array_map(static fn (AccountProvider $runner): string => $runner->key(), $runners);

            throw AgentChoiceRefused::ambiguousModel($model, $keys);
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
            static fn (AccountProvider $provider): bool => $provider->models()->find($model)->isDefined(),
        ));

        if ($runners === []) {
            throw AgentChoiceRefused::unknownModel($model, array_merge(...array_map(self::modelsOf(...), $providers)));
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
}
