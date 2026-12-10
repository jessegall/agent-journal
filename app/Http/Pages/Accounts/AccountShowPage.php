<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Attributes\DataResolver;
use App\Http\Enums\PageData;
use App\Http\Layouts\Accounts\AccountsPageLayout;
use App\Http\Pages\Accounts\Data\AccountHeaderData;
use App\Http\Pages\Accounts\Data\AccountSessionUsageData;
use App\Http\Pages\Accounts\Data\StartAccountData;
use App\Http\Pages\Accounts\Resolvers\AccountHeaderDataResolver;
use App\Http\Pages\Accounts\Resolvers\AccountSessionUsageDataResolver;
use App\Http\Pages\Accounts\Resolvers\StartAccountDataResolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Requests\Profiles\AccountPageRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account beside the Accounts list, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountShowPage extends AccountsPageLayout
{
    public const string ROUTE = 'accounts.account';

    #[DataResolver(AccountHeaderDataResolver::class, invalidatedBy: [PageData::Accounts])]
    public LiveProp|AccountHeaderData $account;

    #[DataResolver(AccountSessionUsageDataResolver::class, invalidatedBy: [PageData::Accounts])]
    public LiveProp|AccountSessionUsageData $sessionUsage;

    #[DataResolver(StartAccountDataResolver::class, invalidatedBy: [PageData::Accounts])]
    public LiveProp|StartAccountData $startAccount;

    #[Hidden, FromContainer(AccountPageRequest::class)]
    public AccountPageRequest $request;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/accounts/partials/AccountReader');
    }

    /**
     * The account's id as the address names it, so the list marks its row without reading the account.
     */
    protected function selectedKey(): string
    {
        return $this->request->targetId();
    }
}
