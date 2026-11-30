<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Connections\ProjectFields as ProjectPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;

#[PermissionGated(ConnectionsOwnerCheck::class)]
#[TypeScript]
final class Project extends RecipePage
{
    /**
     * @use Buildable<ProjectPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Project';

    protected const string FIELDS = ProjectPageDataFields::class;
}
