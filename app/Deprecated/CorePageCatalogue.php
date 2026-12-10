<?php

declare(strict_types=1);

namespace App\Deprecated;

use App\Deprecated\Http\Declarations\AccountPageCatalogue;
use App\Deprecated\Http\Declarations\AgentPageCatalogue;
use App\Deprecated\Http\Declarations\ConnectionPageCatalogue;
use App\Deprecated\Http\Declarations\ProcessPageCatalogue;
use App\Deprecated\Http\Declarations\SettingPageCatalogue;
use App\Deprecated\Http\Declarations\SetupPageCatalogue;
use App\Deprecated\Http\Declarations\SharingPageCatalogue;
use App\Deprecated\Http\Declarations\ShellTypeList;
use App\Deprecated\Http\Declarations\WebPageCatalogue;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;

/**
 * Core's own page declarations, served beside the domains': Web's, Connections', Processes', Profiles', Scripts',
 * Settings', Sharing's and the shell's.
 *
 * @deprecated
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
            new AccountPageCatalogue()->declarations(),
            new SettingPageCatalogue()->declarations(),
            new SetupPageCatalogue()->declarations(),
            new SharingPageCatalogue()->declarations(),
            new ShellTypeList()->declarations(),
        ];
    }
}
