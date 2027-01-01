<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Contracts;

use App\Engine\Drivers\Accounts;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The provider logins in the journal's accounts folder: one folder per account, holding the provider's login file.
 */
#[Scoped]
#[Bind(Accounts\LoginFileWriter::class)]
interface LoginFileWriter
{
    /**
     * Whether the account's folder holds a login of the provider.
     */
    public function hasLogin(string $accountId, AccountProvider $provider): bool;

    /**
     * The long-lived token of the account's login; none without one.
     *
     * @param  string  $accountId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function setupTokenOf(string $accountId, AccountProvider $provider): Option;

    /**
     * The account's folder of session transcripts, made on first use and open to the agents' user, so a run resumes a
     * session an earlier container of the same account wrote.
     */
    public function sessionsPathOf(string $accountId): string;

    /**
     * Writes the provider's login into the account's folder, readable by the agents' user, which mounts it read-only.
     */
    public function write(string $accountId, AccountProvider $provider, string $login): void;

    /**
     * Gives the account the login of a new sign-in, unless a later one did, and removes the new sign-in's folder.
     */
    public function renew(string $accountId, string $loginId, AccountProvider $provider): void;

    /**
     * Erases the account's login; its sessions stay, so agents moved to another account can take them along.
     */
    public function erase(string $accountId, AccountProvider $provider): void;

    /**
     * Removes the folder of each account that is not named, once nothing was written in it for a day.
     *
     * @param  list<string>  $accountIds
     */
    public function removeFoldersExcept(array $accountIds): void;

    /**
     * Copies the session transcripts of one account to another, so agents moved there resume where they were.
     */
    public function copySessions(string $accountId, string $newAccountId): void;

    /**
     * Copies the newest transcript of the session that one of the accounts has to the new account, unless it stands there
     * already; whether the new account has it now.
     *
     * @param  string  $sessionId
     * @param  list<string>  $accountIds
     * @param  string  $newAccountId
     * @return bool
     *
     * @throws AccountRefused when it could not be copied
     */
    public function fetchSession(string $sessionId, array $accountIds, string $newAccountId): bool;

    /**
     * Removes the transcripts of the session from the folder of every one of the accounts, as agents that moved took a copy
     * along.
     *
     * @param  string  $sessionId
     * @param  list<string>  $accountIds
     *
     * @throws AccountRefused while one of them is still there
     */
    public function removeSession(string $sessionId, array $accountIds): void;

    /**
     * The path of the account's login file for the provider.
     */
    public function loginPathOf(string $accountId, AccountProvider $provider): string;

    /**
     * The digest of the saved login a driver is lent a copy of; none when it is lent none or none is saved.
     *
     * @param  string  $accountId
     * @return Option<string>
     */
    public function lentDigestOf(string $accountId): Option;
}
