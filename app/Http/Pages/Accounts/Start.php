<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\AccountOwnerCheck;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Accounts\StartFields as StartAccountPageDataFields;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[PermissionGated(AccountOwnerCheck::class)]
final class Start extends RecipePage
{
    /**
     * @use Buildable<StartAccountPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Account of a start';

    protected const string FIELDS = StartAccountPageDataFields::class;
}
