<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Accounts\AccountsPageLayout;
use App\Http\LiveEventList;
use App\Http\Pages\Accounts\Resolvers\AccountPageTargetDataResolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\View\Accounts\AccountPageTargetData;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account beside the Accounts list, at its own address.
 */
#[TypeScript]
final class AccountShowPage extends AccountsPageLayout
{
    public const string ROUTE = 'accounts.account';

    #[DataResolver(AccountPageTargetDataResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
    public LiveProp|AccountPageTargetData $target;

    #[Hidden, FromContainer(AccountPageTargetDataResolver::class)]
    public AccountPageTargetDataResolver $targetReader;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/accounts/partials/AccountReader');
    }

    protected function selectedKey(): string
    {
        return $this->targetReader->resolve()->account->id;
    }
}
