<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\ConnectionsOwnerCheck;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Connections\DeviceFields as DeviceApprovalPageDataFields;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[PermissionGated(ConnectionsOwnerCheck::class)]
final class Device extends RecipePage
{
    /**
     * @use Buildable<DeviceApprovalPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Approve a terminal';

    protected const string FIELDS = DeviceApprovalPageDataFields::class;
}
