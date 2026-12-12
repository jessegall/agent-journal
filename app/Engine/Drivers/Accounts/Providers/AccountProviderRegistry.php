<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Exceptions\AccountProviderMissing;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every account provider by the key it is stored under, listed by the drivers' service provider.
 */
final readonly class AccountProviderRegistry
{
    /**
     * @param  array<string, class-string<AccountProvider>>  $providers
     */
    public function __construct(private array $providers) {}

    /**
     * The provider stored under the key.
     */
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
    public function keys(): array
    {
        return array_keys($this->providers);
    }

    /**
     * The provider whose agents run on the driver; none for a driver no provider's agents use.
     *
     * @return Option<AccountProvider>
     */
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
     * The provider of a listed class.
     *
     * @param  class-string<AccountProvider>  $class
     * @return AccountProvider
     */
    private static function providerOf(string $class): AccountProvider
    {
        return new $class();
    }
}
