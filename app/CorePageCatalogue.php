<?php

declare(strict_types=1);

namespace App;

use App\Http\Declarations\AgentPageCatalogue;
use App\Http\Declarations\ConnectionPageCatalogue;
use App\Http\Declarations\ProcessPageCatalogue;
use App\Http\Declarations\ProfilePageCatalogue;
use App\Http\Declarations\ScriptPageCatalogue;
use App\Http\Declarations\SettingPageCatalogue;
use App\Http\Declarations\SetupPageCatalogue;
use App\Http\Declarations\SharingPageCatalogue;
use App\Http\Declarations\ShellTypeList;
use App\Http\Declarations\WebPageCatalogue;
use App\Http\Navigation\Declarations\DomainClient;

/**
 * Core's own page declarations, served beside the domains': Web's, Connections', Processes', Profiles', Scripts',
 * Settings', Sharing's and the shell's loaders.
 */
final class CorePageCatalogue
{
    /**
     * @return list<DomainClient>
     */
    public static function declarations(): array
    {
        return [
            new WebPageCatalogue()->declarations(),
            new AgentPageCatalogue()->declarations(),
            new ConnectionPageCatalogue()->declarations(),
            new ProcessPageCatalogue()->declarations(),
            new ProfilePageCatalogue()->declarations(),
            new ScriptPageCatalogue()->declarations(),
            new SettingPageCatalogue()->declarations(),
            new SetupPageCatalogue()->declarations(),
            new SharingPageCatalogue()->declarations(),
            new ShellTypeList()->declarations(),
        ];
    }
}
