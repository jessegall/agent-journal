<?php

declare(strict_types=1);

namespace App\Deprecated\Setups;

use App\Deprecated\Setups\Contracts\SetupProvider;

/**
 * The setups the domains declare, each named by its provider's class and built when the catalogue is read.
 *
 * @deprecated
 */
final class SetupProviderRegistry
{
    /**
     * @var list<class-string<SetupProvider>>
     */
    private array $providers = [];

    /**
     * @param  class-string<SetupProvider>  $provider
     */
    public function add(string $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * @return list<class-string<SetupProvider>>
     */
    public function providers(): array
    {
        return $this->providers;
    }
}
