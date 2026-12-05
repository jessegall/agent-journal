<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Layouts\Accounts\AccountsPageLayout;
use App\Http\Pages\Accounts\Resolvers\AccountPageTargetResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\View\Accounts\AccountPageTargetData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account beside the Accounts list, at its own address.
 */
#[TypeScript]
final class AccountShowPage extends AccountsPageLayout
{
    public const string ROUTE = 'accounts.account';

    #[Resolver(AccountPageTargetResolver::class)]
    public AccountPageTargetData $target;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/accounts/partials/AccountReader');
    }

    protected function selectedKey(): string
    {
        return $this->target->account->id;
    }

    /**
     * The listed accounts and the account shown, which change as it is checked, renamed or removed.
     *
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [
            ...parent::liveProps(),
            'target',
        ];
    }
}
