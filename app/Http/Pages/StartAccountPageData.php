<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Accounts\AccountOwnerCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

#[PermissionGated(AccountOwnerCheck::class)]
final class StartAccountPageData extends LayoutPageData
{
    /**
     * @use Buildable<StartAccountPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = StartAccountPageDataFields::class;
}
