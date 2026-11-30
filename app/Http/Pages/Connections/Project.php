<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\ConnectionsOwnerCheck;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Connections\ProjectFields as ProjectPageDataFields;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[PermissionGated(ConnectionsOwnerCheck::class)]
final class Project extends RecipePage
{
    /**
     * @use Buildable<ProjectPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Project';

    protected const string FIELDS = ProjectPageDataFields::class;
}
