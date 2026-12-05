<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\Data\AccountListData;
use App\Http\Layouts\Accounts\AccountsPageLayout;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Accounts page with the add-account sign-in beside the list, at its own address.
 */
#[TypeScript]
class AccountsNewPage extends AccountsPageLayout
{
    public const string ROUTE = 'accounts.new';

    #[Resolver(AccountAddFormResolver::class)]
    public AccountListData $addForm;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/accounts/partials/AddAccountSection');
    }

    /**
     * The listed accounts and the add-account wizard, whose sign-in attempt waits for its answer or ends.
     *
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [
            ...parent::liveProps(),
            'addForm',
        ];
    }
}
