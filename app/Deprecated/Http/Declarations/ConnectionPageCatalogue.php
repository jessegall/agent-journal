<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Projects\Data\CloneProgressData;
use App\Deprecated\Projects\Data\RepositoryData;
use App\Deprecated\Projects\Data\RepositoryImportData;
use App\Deprecated\Projects\Data\RepositoryPageData;
use App\Deprecated\Projects\Data\RepositoryPageInput;
use App\Deprecated\Records\Contracts\TypeProvider;

/**
 * The pages Core's Connections declares, for the owner alone, under /connections: the Connected projects window.
 *
 * @deprecated
 */
final class ConnectionPageCatalogue implements NavigationProvider, TypeProvider
{
    /**
     * The Projects page, in the sidebar.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('projects', 'Projects', 'connections.projects', Icon::Project, position: 55),
        ];
    }

    /**
     * The data classes these pages own, generated in the connections module.
     */
    public function types(): array
    {
        return [
            RepositoryPageInput::class,
            RepositoryPageData::class,
            RepositoryData::class,
            CloneProgressData::class,
            RepositoryImportData::class,
        ];
    }

    /**
     * The Connections pages under their own key, connections, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Connections', 'connections');
    }
}
