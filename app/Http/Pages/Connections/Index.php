<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Connections\IndexFields as ConnectedProjectsPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;

#[PermissionGated(ConnectionsOwnerCheck::class)]
#[TypeScript]
final class Index extends RecipePage
{
    /**
     * @use Buildable<ConnectedProjectsPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Connected projects';

    protected const string FIELDS = ConnectedProjectsPageDataFields::class;
}
