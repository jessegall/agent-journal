<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\ConnectionsOwnerCheck;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Connections\FileFields as FilePageDataFields;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[PermissionGated(ConnectionsOwnerCheck::class)]
final class File extends RecipePage
{
    /**
     * @use Buildable<FilePageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'File';

    protected const string FIELDS = FilePageDataFields::class;
}
