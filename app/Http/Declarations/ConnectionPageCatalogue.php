<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Projects\Data\CloneProgressData;
use App\Projects\Data\RepositoryData;
use App\Projects\Data\RepositoryImportData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;
use App\Projects\Models\Project;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Connections declares, for the owner alone, under /connections: the Connected projects window.
 */
final class ConnectionPageCatalogue implements NavigationProvider, TypeProvider
{
    /**
     * The Projects page, in the sidebar.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('projects', 'Projects', 'connections.projects', Icon::Project, position: 55)
                ->visibleWhen(AccessType::Create, Project::class),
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
