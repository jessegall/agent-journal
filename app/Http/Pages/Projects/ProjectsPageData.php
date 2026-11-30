<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

/**
 * The Projects page and its declared list and reader.
 */
#[PermissionGated(ConnectionsOwnerCheck::class)]
final class ProjectsPageData extends LayoutPageData
{
    /**
     * @use Buildable<ProjectsPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = ProjectsPageDataFields::class;
}
