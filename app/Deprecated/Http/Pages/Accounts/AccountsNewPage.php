<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts;

use App\Deprecated\Accounts\Data\AccountListData;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Accounts\AccountsPageLayout;
use App\Deprecated\Http\Pages\Accounts\Resolvers\AccountAddFormDataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Accounts page with the add-account sign-in beside the list, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
class AccountsNewPage extends AccountsPageLayout
{
    public const string ROUTE = 'accounts.new';

    #[DataResolver(AccountAddFormDataResolver::class, invalidatedBy: [PageData::Accounts])]
    public LiveProp|AccountListData $addForm;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/accounts/partials/AddAccountSection');
    }
}
