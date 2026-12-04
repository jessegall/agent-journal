<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Loaders\Projects\GithubRepositoriesLoader;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Projects\ConnectionsOwnerCheck;
use App\Projects\Data\CloneProgressData;
use App\Projects\Data\FolderSearchData;
use App\Projects\Data\RepositoryData;
use App\Projects\Data\RepositoryImportData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Connections declares, for the owner alone, under /connections: the Connected projects window.
 */
final class ConnectionsPages implements LoaderProvider, NavigationProvider, TypeProvider
{
    /**
     * The Projects page, in the sidebar.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('projects', 'Projects', 'connections.projects', Icon::Project, position: 55)
                ->visibleWhen(ConnectionsOwnerCheck::class),
        ];
    }

    /**
     * The repositories Add project offers to pick from, for the owner alone.
     */
    public function loaders(): array
    {
        return [
            Loader::make('github-repositories', GithubRepositoriesLoader::class)
                ->visibleWhen(ConnectionsOwnerCheck::class),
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
            FolderSearchData::class,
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
