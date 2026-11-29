<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

#[PermissionGated(ConnectionsOwnerCheck::class)]
final class ConnectedProjectsPageData extends LayoutPageData
{
    /**
     * @use Buildable<ConnectedProjectsPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = ConnectedProjectsPageDataFields::class;
}
