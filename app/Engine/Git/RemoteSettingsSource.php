<?php

declare(strict_types=1);

namespace App\Engine\Git;

use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Gives Git the settings to read the remote of a repository for an actor, such as the address where the journal signs in
 * for it. A setting may hold a key for that one remote, so Git has them only in a repository no agent ever wrote in.
 */
interface RemoteSettingsSource
{
    /**
     * The value of each setting of Git to read this remote alone, by its name; empty for one that is read without a
     * login of the actor.
     *
     * @param  string  $remote  its address on the web
     * @param  string  $actorId
     * @param  Option<string>  $accountId  the one account to read with, or RemoteSettingsReader::ANYONE for none;
     *                                     every account of the actor without it
     * @return array<string, string>
     */
    public function settingsForRemote(string $remote, string $actorId, Option $accountId = new None()): array;

    /**
     * The accounts of the actor that Git may sign in with for the remote, in the order they are tried.
     *
     * @param  string  $remote  its address on the web
     * @param  string  $actorId
     * @return list<RemoteAccount>
     */
    public function accountsFor(string $remote, string $actorId): array;

    /**
     * The address on the web of a remote on a server the actor connected, however it is written; none for one elsewhere.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @return Option<string>
     */
    public function addressOf(string $remote, string $actorId): Option;

    /**
     * The names of the accounts Git may sign in with to read the remote for the actor, in the order they are tried; empty
     * for one that is read without a login.
     *
     * @param  string  $remote  its address on the web
     * @param  string  $actorId
     * @return list<string>
     */
    public function accountNamesFor(string $remote, string $actorId): array;

    /**
     * The address of the page where a user connects an account.
     */
    public function accountsAddress(): string;
}
