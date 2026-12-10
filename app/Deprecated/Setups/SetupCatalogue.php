<?php

declare(strict_types=1);

namespace App\Deprecated\Setups;

use App\Deprecated\Setups\Contracts\SetupProvider;
use App\Deprecated\Setups\Dtos\Support\Setup;
use App\Deprecated\Setups\Exceptions\SetupUndeclared;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Setups\WelcomeSetup;
use App\Deprecated\Setups\SetupProviderRegistry;

/**
 * Every setup the journal offers the owner, in the order they are offered.
 *
 * @deprecated
 */
final readonly class SetupCatalogue
{
    public function __construct(
        private WelcomeSetup $welcome,
        private SetupProviderRegistry $providers,
        private Container $container,
    ) {}

    /**
     * The welcome setup, then the setups the domains declare.
     *
     * @return list<Setup>
     */
    public function all(): array
    {
        $declared = array_map($this->declared(...), $this->providers->providers());

        return [
            $this->welcome->declare(),
            ...$declared,
        ];
    }

    /**
     * @throws SetupUndeclared when no setup is declared under the key
     */
    public function find(string $key): Setup
    {
        foreach ($this->all() as $setup) {
            if (self::hasKey($setup, $key)) {
                return $setup;
            }
        }

        throw SetupUndeclared::setup($key);
    }

    /**
     * @param  class-string<SetupProvider>  $provider
     */
    private function declared(string $provider): Setup
    {
        $setupProvider = $this->container->make($provider);

        return $setupProvider->declare();
    }

    private static function hasKey(Setup $setup, string $key): bool
    {
        return $setup->key === $key;
    }
}
