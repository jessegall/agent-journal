<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Contracts;
use App\Engine\Drivers\Accounts\Exceptions\AccountProviderMissing;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\KeyedClassRegistry;
use App\Engine\Options\Option;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Every account provider by the key it is stored under. Each is listed once, and brings its drivers and its hooks.
 *
 * @extends KeyedClassRegistry<AccountProvider>
 */
final readonly class AccountProviderRegistry extends KeyedClassRegistry implements Contracts\AccountProviderRegistry
{
    /**
     * @param  list<class-string<AccountProvider>>  $providers
     * @param  Container  $container
     */
    public function __construct(array $providers, private Container $container)
    {
        parent::__construct($providers);
    }

    /**
     * The provider stored under the key.
     */
    #[Override]
    public function of(string $key): AccountProvider
    {
        $class = $this->classes[$key] ?? throw AccountProviderMissing::forKey($key);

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
        $classes = array_values($this->classes);

        return array_map(self::providerOf(...), $classes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function privateFiles(): array
    {
        $names = [];

        foreach ($this->all() as $provider) {
            $names = [...$names, ...$provider->files()->instructionFiles()->privateFiles];
        }

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeCacheFolders(): array
    {
        $folders = array_map(
            static fn (AccountProvider $provider): array => $provider->files()->homeCacheFolders(),
            $this->all(),
        );

        return array_merge(...$folders);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunFolders(): array
    {
        $folders = array_map(
            static fn (AccountProvider $provider): array => $provider->files()->openRunFolders(),
            $this->all(),
        );

        return array_merge(...$folders);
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
     * {@inheritDoc}
     */
    #[Override]
    protected static function keyOf(string $class): string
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hooksFor(string $key): Option
    {
        return Option::fromValue($this->classes[$key] ?? null)->map(self::providerOf(...))->map($this->hooksOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hooksOfDriver(string $driver): ProviderHookProtocol
    {
        return $this->hooksOf($this->ofDriver($driver));
    }

    /**
     * The hooks the provider names.
     */
    private function hooksOf(AccountProvider $provider): ProviderHookProtocol
    {
        return $this->container->make($provider->hookProtocol());
    }
}
