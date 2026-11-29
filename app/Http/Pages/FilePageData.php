<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

#[PermissionGated(ConnectionsOwnerCheck::class)]
final class FilePageData extends LayoutPageData
{
    /**
     * @use Buildable<FilePageDataFields>
     */
    use Buildable;

    protected const string FIELDS = FilePageDataFields::class;
}
