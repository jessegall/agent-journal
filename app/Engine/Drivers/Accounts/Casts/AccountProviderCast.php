<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Casts;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Turns a stored provider key into its account provider and back, for a model column and for a Data property.
 *
 * @implements CastsAttributes<AccountProvider, AccountProvider|string>
 */
final readonly class AccountProviderCast implements Cast, CastsAttributes, Transformer
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * Gives nothing to keep, as the providers belong to the application that runs.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [];
    }

    /**
     * Takes the providers of the application that runs.
     *
     * @param  array<string, mixed>  $data
     */
    public function __unserialize(array $data): void
    {
        $this->providers = Container::getInstance()->make(AccountProviderRegistry::class);
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array<string, mixed>  $attributes
     * @return AccountProvider
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): AccountProvider
    {
        return $this->providerOf($value);
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array<string, mixed>  $attributes
     * @return string
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $this->providerOf($value)->key();
    }

    /**
     * @param  DataProperty  $property
     * @param  mixed  $value
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return AccountProvider
     */
    #[Override]
    public function cast(
        DataProperty $property,
        mixed $value,
        array $properties,
        CreationContext $context,
    ): AccountProvider {
        return $this->providerOf($value);
    }

    /**
     * Gives the key a provider is stored under, for output.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): string
    {
        return $this->providerOf($value)->key();
    }

    /**
     * The provider a value names: the provider itself, or the key it is stored under.
     */
    private function providerOf(mixed $value): AccountProvider
    {
        if ($value instanceof AccountProvider) {
            return $value;
        }

        return $this->providers->of((string) $value);
    }
}
