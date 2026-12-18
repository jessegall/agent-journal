<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Contracts;
use App\Engine\Drivers\Accounts\Exceptions\AccountProviderMissing;
use App\Engine\Drivers\ClassesByKey;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Every account provider by the key it is stored under. Each is listed once, and brings its drivers and its hooks.
 */
final readonly class AccountProviderRegistry implements Contracts\AccountProviderRegistry
{
    /**
     * @var array<string, class-string<AccountProvider>>
     */
    private array $providers;

    /**
     * @param  list<class-string<AccountProvider>>  $providers
     */
    public function __construct(array $providers)
    {
        $this->providers = ClassesByKey::of($providers, self::keyOf(...));
    }

    /**
     * The provider stored under the key.
     */
    #[Override]
    public function of(string $key): AccountProvider
    {
        $class = $this->providers[$key] ?? throw AccountProviderMissing::forKey($key);

        return self::providerOf($class);
    }

    /**
     * Every provider, in the order they are listed.
     *
     * @return list<AccountProvider>
     */
    #[Override]
    public function all(): array
    {
        $classes = array_values($this->providers);

        return array_map(self::providerOf(...), $classes);
    }

    /**
     * The keys every provider is stored under.
     *
     * @return list<string>
     */
    #[Override]
    public function keys(): array
    {
        return array_keys($this->providers);
    }

    /**
     * The names of every program's private project files, which nothing the journal moves or reads carries.
     *
     * @return list<string>
     */
    public function privateFiles(): array
    {
        $names = [];

        foreach ($this->all() as $provider) {
            $names = [
                ...$names,
                ...$provider->instructionFiles()->privateFiles,
            ];
        }

        return $names;
    }

    /**
     * The drivers of every provider.
     *
     * @return list<class-string<Driver>>
     */
    #[Override]
    public function drivers(): array
    {
        $drivers = array_map(static fn (AccountProvider $provider): array => $provider->drivers(), $this->all());

        return array_merge(...$drivers);
    }

    /**
     * The hooks of each provider, by the provider's key.
     *
     * @return array<string, class-string<ProviderHookProtocol>>
     */
    #[Override]
    public function hookProtocols(): array
    {
        $protocols = [];

        foreach ($this->all() as $provider) {
            $protocols[$provider->key()] = $provider->hookProtocol();
        }

        return $protocols;
    }

    /**
     * The provider whose agents run on the driver; none for a driver no provider's agents use.
     *
     * @param  string  $driver
     * @return Option<AccountProvider>
     */
    #[Override]
    public function ofAgentDriver(string $driver): Option
    {
        foreach ($this->all() as $provider) {
            $isProvidersDriver = $provider->agentDriver() === $driver;

            if ($isProvidersDriver) {
                return new Some($provider);
            }
        }

        return None::create();
    }

    /**
     * The key a provider class is stored under.
     *
     * @param  class-string<AccountProvider>  $class
     * @return string
     */
    private static function keyOf(string $class): string
    {
        return self::providerOf($class)->key();
    }

    /**
     * The provider of a listed class.
     *
     * @param  class-string<AccountProvider>  $class
     * @return AccountProvider
     */
    private static function providerOf(string $class): AccountProvider
    {
        return new $class();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ofDriver(string $driver): AccountProvider
    {
        $class = $driver::provider();

        foreach ($this->all() as $provider) {
            if ($provider instanceof $class) {
                return $provider;
            }
        }

        return new $class();
    }
}
