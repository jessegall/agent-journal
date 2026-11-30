<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Connections\ConnectionsOwnerCheck;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Projects\IndexFields as ProjectsPageDataFields;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page and its declared list and reader.
 */
#[TypeScript]
#[PermissionGated(ConnectionsOwnerCheck::class)]
final class Index extends RecipePage
{
    /**
     * @use Buildable<ProjectsPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Projects';

    protected const string FIELDS = ProjectsPageDataFields::class;
}
