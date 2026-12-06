<?php

declare(strict_types=1);

namespace App;

use App\Http\Declarations\AgentsPages;
use App\Http\Declarations\ConnectionsPages;
use App\Http\Declarations\ProcessPages;
use App\Http\Declarations\ProfilesPages;
use App\Http\Declarations\ScriptsPages;
use App\Http\Declarations\SettingsPages;
use App\Http\Declarations\SetupsPages;
use App\Http\Declarations\SharingPages;
use App\Http\Declarations\ShellLoaders;
use App\Http\Declarations\WebPages;
use App\Http\Navigation\Declarations\DomainClient;

/**
 * Core's own page declarations, served beside the domains': Web's, Connections', Processes', Profiles', Scripts',
 * Settings', Sharing's and the shell's loaders.
 */
final class CorePages
{
    /**
     * @return list<DomainClient>
     */
    public static function declarations(): array
    {
        return [
            new WebPages()->declarations(),
            new AgentsPages()->declarations(),
            new ConnectionsPages()->declarations(),
            new ProcessPages()->declarations(),
            new ProfilesPages()->declarations(),
            new ScriptsPages()->declarations(),
            new SettingsPages()->declarations(),
            new SetupsPages()->declarations(),
            new SharingPages()->declarations(),
            new ShellLoaders()->declarations(),
        ];
    }
}
