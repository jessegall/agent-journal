<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Connections\DeviceFields as DeviceApprovalPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;

#[PermissionGated(ConnectionsOwnerCheck::class)]
#[TypeScript]
final class Device extends RecipePage
{
    /**
     * @use Buildable<DeviceApprovalPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Approve a terminal';

    protected const string FIELDS = DeviceApprovalPageDataFields::class;
}
