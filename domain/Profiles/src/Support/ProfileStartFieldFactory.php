<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Container;

/**
 * The fields of what an agent of a profile runs on: the program, and the model and effort that follow the chosen program.
 * Each offers what the programs have, with the profile's own value when that is no longer among it.
 */
final readonly class ProfileStartFieldFactory
{
    private const string PROGRAM = 'program';

    /**
     * @param  list<AccountProvider>  $providers
     * @param  string  $program
     * @param  string  $model
     * @param  string  $effort
     */
    private function __construct(
        private array $providers,
        private string $program,
        private string $model,
        private string $effort,
    ) {}

    /**
     * The fields of a new profile, on what the first program starts with.
     */
    public static function ofNew(): self
    {
        $providers = self::offered();
        $first = $providers[0];

        return new self($providers, $first->key(), $first->modelKeys()[0], $first->effortKeys()[0]);
    }

    /**
     * The fields with the values of the profile.
     */
    public static function ofProfile(Profile $profile): self
    {
        $providers = self::offered();

        return new self($providers, $profile->program, $profile->model, $profile->effort);
    }

    /**
     * The three fields in their order.
     *
     * @return list<CreationFieldData>
     */
    public function fields(): array
    {
        $models = $this->optionsOf(
            static fn (AccountProvider $provider): array => $provider->modelKeys(),
            $this->model,
        );

        $efforts = $this->optionsOf(
            static fn (AccountProvider $provider): array => $provider->effortKeys(),
            $this->effort,
        );

        return [
            CreationFieldData::choice(self::PROGRAM, __('profiles.start_field.fields.label.program'), $this->programs(), $this->program),
            CreationFieldData::choice('model', __('profiles.start_field.fields.label.model'), $models, $this->model, self::PROGRAM),
            CreationFieldData::choice('effort', __('profiles.start_field.fields.label.effort'), $efforts, $this->effort, self::PROGRAM),
        ];
    }

    /**
     * The programs the journal runs.
     *
     * @return list<AccountProvider>
     */
    private static function offered(): array
    {
        return Container::getInstance()->make(AccountProviderRegistry::class)->all();
    }

    /**
     * Every program by its name.
     *
     * @return list<CreationOptionData>
     */
    private function programs(): array
    {
        $options = [];

        foreach ($this->providers as $provider) {
            $options[] = CreationOptionData::from(['value' => $provider->key(), 'label' => $provider->label()]);
        }

        $current = CreationOptionData::from(['value' => $this->program, 'label' => $this->program]);

        return self::withCurrent($options, $current);
    }

    /**
     * What each program has, offered while that program is chosen.
     *
     * @param  callable(AccountProvider): list<string>  $keysOf
     * @param  string  $current
     * @return list<CreationOptionData>
     */
    private function optionsOf(callable $keysOf, string $current): array
    {
        $options = [];

        foreach ($this->providers as $provider) {
            foreach ($keysOf($provider) as $key) {
                $options[] = CreationOptionData::under($provider->key(), $key);
            }
        }

        return self::withCurrent($options, CreationOptionData::under($this->program, $current));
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
        $offered = array_filter($options, static fn (CreationOptionData $option): bool => $option->isSameAs($current));

        if ($offered !== []) {
            return $options;
        }

        return [
            ...$options,
            $current,
        ];
    }
}
