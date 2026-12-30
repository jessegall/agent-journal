<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;

/**
 * Runs a provider's own login in a container: starts it, reads what it printed, hands it the pasted code, and keeps
 * the login file it wrote as the account's.
 */
interface LoginLauncher
{
    /**
     * Starts the provider's login for the login id, and gives its container's id.
     */
    public function start(string $loginId, AccountProvider $provider): string;

    /**
     * Whether the provider's image is built, so a start does not build it first.
     */
    public function isPrepared(AccountProvider $provider): bool;

    /**
     * What the login's driver printed so far.
     */
    public function outputOf(string $containerId): string;

    /**
     * Whether the login's driver still runs.
     */
    public function isRunning(string $containerId): bool;

    /**
     * Hands the login's driver the code the user pasted back.
     */
    public function submitCode(string $loginId, #[\SensitiveParameter] string $code): void;

    /**
     * What the provider's account name file holds, read before the login is finished; none when it wrote none.
     *
     * @param  string  $loginId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function accountNameSourceOf(string $loginId, AccountProvider $provider): Option;

    /**
     * Keeps the login file the driver wrote as the account's, removes the container, and gives the login; none when
     * no login came.
     *
     * @param  string  $loginId
     * @param  AccountProvider  $provider
     * @param  string  $containerId
     * @param  string  $output
     * @return Option<string>
     */
    public function finish(string $loginId, AccountProvider $provider, string $containerId, string $output): Option;

    /**
     * Stops and removes the driver of a login the user left, keeping nothing it wrote.
     */
    public function discard(string $loginId, string $containerId): void;
}
