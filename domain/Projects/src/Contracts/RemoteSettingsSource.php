<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

/**
 * Gives Git the settings to read the remote of a repository for an agent, such as the address where the journal signs in
 * for it. No setting holds a login.
 */
interface RemoteSettingsSource
{
    /**
     * The value of each setting of Git, by its name.
     *
     * @return array<string, string>
     */
    public function settingsFor(string $actorId): array;
}
