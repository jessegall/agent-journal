<?php

declare(strict_types=1);

namespace App;

use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Pages\AgentsPages;
use App\Http\Pages\ConnectionsPages;
use App\Http\Pages\ProcessPages;
use App\Http\Pages\ProfilesPages;
use App\Http\Pages\ScriptsPages;
use App\Http\Pages\SettingsPages;
use App\Http\Pages\SetupsPages;
use App\Http\Pages\SharingPages;
use App\Http\Pages\ShellLoaders;
use App\Http\Pages\WebPages;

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
