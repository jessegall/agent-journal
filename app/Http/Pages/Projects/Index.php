<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Projects\IndexFields as ProjectsPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;

/**
 * The Projects page and its declared list and reader.
 */
#[PermissionGated(ConnectionsOwnerCheck::class)]
#[TypeScript]
final class Index extends RecipePage
{
    /**
     * @use Buildable<ProjectsPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Projects';

    protected const string FIELDS = ProjectsPageDataFields::class;
}
