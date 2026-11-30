<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\AccountOwnerCheck;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Accounts\IndexFields as AccountsPageDataFields;
use App\Web\Attributes\Paged;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[Paged('page', size: 25), PermissionGated(AccountOwnerCheck::class)]
final class Index extends RecipePage
{
    /** @use Buildable<AccountsPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Accounts';

    protected const string FIELDS = AccountsPageDataFields::class;
}
