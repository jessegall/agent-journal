<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Connections\ConnectionsOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

#[PermissionGated(ConnectionsOwnerCheck::class)]
final class DeviceApprovalPageData extends LayoutPageData
{
    /**
     * @use Buildable<DeviceApprovalPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = DeviceApprovalPageDataFields::class;
}
