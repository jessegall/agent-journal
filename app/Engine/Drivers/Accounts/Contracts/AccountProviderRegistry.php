<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Options\Option;

/**
 * Every account provider by the key it is stored under, the way domains read them.
 */
interface AccountProviderRegistry
{
    /**
     * The provider stored under the key.
     */
    public function of(string $key): AccountProvider;

    /**
     * Every provider, in the order they are listed.
     *
     * @return list<AccountProvider>
     */
    public function all(): array;

    /**
     * The keys every provider is stored under.
     *
     * @return list<string>
     */
    public function keys(): array;

    /**
     * The names of every program's private project files, which nothing the journal moves or reads carries.
     *
     * @return list<string>
     */
    public function privateFiles(): array;

    /**
     * The drivers of every provider.
     *
     * @return list<class-string<Driver>>
     */
    public function drivers(): array;

    /**
     * The provider whose agents run on the driver; none for a driver no provider's agents use.
     *
     * @param  string  $driver
     * @return Option<AccountProvider>
     */
    public function ofAgentDriver(string $driver): Option;

    /**
     * The provider the driver names as its own, an interactive driver's too.
     *
     * @param  class-string<Driver>  $driver
     * @return AccountProvider
     */
    public function ofDriver(string $driver): AccountProvider;

    /**
     * The hooks of the provider stored under the key; none for a key of no provider.
     *
     * @param  string  $key
     * @return Option<ProviderHookProtocol>
     */
    public function hooksFor(string $key): Option;

    /**
     * The hooks of the program the driver runs.
     *
     * @param  class-string<Driver>  $driver
     * @return ProviderHookProtocol
     */
    public function hooksOfDriver(string $driver): ProviderHookProtocol;
}
