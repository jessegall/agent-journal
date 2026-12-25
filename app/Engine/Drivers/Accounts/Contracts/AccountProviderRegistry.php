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
     * The names of every driver's private project files, which nothing the journal moves or reads carries.
     *
     * @return list<string>
     */
    public function privateFiles(): array;

    /**
     * The home folders the registered drivers' tools use while working in local copies.
     *
     * @return list<string>
     */
    public function homeCacheFolders(): array;

    /**
     * The folders in a run's own folder on the user's machine that its agent may open: where the registered drivers
     * save its output, and what they keep there for it, such as its skills.
     *
     * @return list<string>
     */
    public function openRunFolders(): array;

    /**
     * The drivers of every provider.
     *
     * @return list<class-string<Driver>>
     */
    public function drivers(): array;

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
     * The hooks of the driver the driver runs.
     *
     * @param  class-string<Driver>  $driver
     * @return ProviderHookProtocol
     */
    public function hooksOfDriver(string $driver): ProviderHookProtocol;
}
