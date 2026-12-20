<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Container\Container;

/**
 * The fields of what an agent of a profile runs on: the driver, and the model and effort that follow the chosen driver.
 * A model or an effort the driver no longer has stays offered while the profile has it.
 */
final readonly class ProfileStartFieldFactory
{
    /**
     * The driver.
     */
    private const string DRIVER = 'driver';

    /**
     * @param  list<AccountProvider>  $providers
     * @param  AccountProvider  $driver
     * @param  string  $model
     * @param  string  $effort
     */
    private function __construct(
        private array $providers,
        private AccountProvider $driver,
        private string $model,
        private string $effort,
    ) {}

    /**
     * The fields of a new profile, on what the first driver starts with.
     */
    public static function ofNew(): self
    {
        $providers = self::offered();
        $first = $providers[0];

        return new self($providers, $first, $first->modelKeys()[0], $first->defaultEffort()->key());
    }

    /**
     * The fields with the values of the profile.
     */
    public static function ofProfile(ProfileResource $profile): self
    {
        $providers = self::offered();

        return new self($providers, $profile->driver, $profile->model, $profile->effort);
    }

    /**
     * The three fields in their order.
     *
     * @return list<CreationFieldData>
     */
    public function fields(): array
    {
        $models = $this->optionsOf(
            static fn (AccountProvider $provider): array => $provider->models(),
            $this->model,
        );

        $efforts = $this->optionsOf(
            static fn (AccountProvider $provider): array => $provider->efforts(),
            $this->effort,
        );

        $driver = Option::fromValue($this->driver->key());

        return [
            CreationFieldData::choice(
                self::DRIVER,
                __('profiles.start_field.fields.label.driver'),
                $this->drivers(),
                $driver,
            ),
            CreationFieldData::choice(
                'model',
                __('profiles.start_field.fields.label.model'),
                $models,
                Option::fromValue($this->model),
                new Some(self::DRIVER),
            ),
            CreationFieldData::choice(
                'effort',
                __('profiles.start_field.fields.label.effort'),
                $efforts,
                Option::fromValue($this->effort),
                new Some(self::DRIVER),
            ),
        ];
    }

    /**
     * The drivers the journal runs.
     *
     * @return list<AccountProvider>
     */
    private static function offered(): array
    {
        return Container::getInstance()->make(AccountProviderRegistry::class)->all();
    }

    /**
     * Every driver by its name.
     *
     * @return list<CreationOptionData>
     */
    private function drivers(): array
    {
        $options = [];

        foreach ($this->providers as $provider) {
            $options[] = CreationOptionData::from([
                'value' => $provider->key(),
                'label' => $provider->label(),
            ]);
        }

        return $options;
    }

    /**
     * What each driver has, offered while that driver is chosen.
     *
     * @param  callable(AccountProvider): list<DriverModel|DriverEffort>  $choicesOf
     * @param  string  $current
     * @return list<CreationOptionData>
     */
    private function optionsOf(callable $choicesOf, string $current): array
    {
        $options = [];

        foreach ($this->providers as $provider) {
            foreach ($choicesOf($provider) as $choice) {
                $options[] = CreationOptionData::under($provider->key(), $choice->key(), $choice->label());
            }
        }

        return self::withCurrent($options, CreationOptionData::under($this->driver->key(), $current, $current));
    }

    /**
     * The options with the current one, when they do not hold it.
     *
     * @param  list<CreationOptionData>  $options
     * @param  CreationOptionData  $current
     * @return list<CreationOptionData>
     */
    private static function withCurrent(array $options, CreationOptionData $current): array
    {
        $offered = array_filter($options, static fn (CreationOptionData $option): bool => $option->equals($current));

        if ($offered !== []) {
            return $options;
        }

        return [...$options, $current];
    }
}
