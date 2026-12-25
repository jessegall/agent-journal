<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;

/**
 * Gives Git the settings to read the remote of a repository for an actor, such as the address where the journal signs in
 * for it. No setting holds a login.
 */
interface RemoteSettingsSource
{
    /**
     * The value of each setting of Git for every remote the agent may read, by its name.
     *
     * @return array<string, string>
     */
    public function settingsFor(string $actorId): array;

    /**
     * The value of each setting of Git to read this remote alone, by its name; empty for one that is read without a
     * login of the actor.
     *
     * @param  string  $remote  its address on the web
     * @param  string  $actorId
     * @return array<string, string>
     */
    public function settingsForRemote(string $remote, string $actorId): array;

    /**
     * The address on the web of a remote on a server the actor connected, however it is written; none for one elsewhere.
     *
     * @param  string  $remote
     * @param  string  $actorId
     * @return Option<string>
     */
    public function addressOf(string $remote, string $actorId): Option;
}
