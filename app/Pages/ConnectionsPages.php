<?php

declare(strict_types=1);

namespace App\Pages;

use App\Connections\ConnectionsOwnerCheck;
use App\Connections\Data\FileCommentData;
use App\Connections\Data\FileThreadData;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Connections declares, for the owner alone, under /connections: the Connected projects window.
 */
final class ConnectionsPages implements NavigationProvider, TypeProvider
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
     * The data classes these pages own, generated in the connections module.
     */
    public function types(): array
    {
        return [
            FileCommentData::class,
            FileThreadData::class,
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
