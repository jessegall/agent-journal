<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\Data\AccountListData;
use App\Http\Attributes\DataResolver;
use App\Http\Enums\PageData;
use App\Http\Layouts\Accounts\AccountsPageLayout;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormDataResolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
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
