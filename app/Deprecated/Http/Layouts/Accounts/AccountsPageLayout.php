<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Accounts;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Data\SignInReceiptData;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\Accounts\AccountShowPage;
use App\Deprecated\Http\Pages\Accounts\Resolvers\AccountsBackDataResolver;
use App\Deprecated\Http\Pages\Accounts\Resolvers\SignInReceiptDataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Http\Requests\Accounts\SignInReceiptRequest;
use App\Deprecated\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use App\Deprecated\Http\View\Accounts\AccountListItemData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Accounts page: the owner's accounts a page at a time, each drawn by the account row with its driver, usage and
 * sign-in state. What fills the slot beside the list is each page's own: where to start, the add-account sign-in, or
 * one account.
 *
 * @extends ListPageLayout<Account>
 *
 * @deprecated
 */
#[TypeScript]
abstract class AccountsPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'accounts/Index';

    #[DataResolver(
        SignInReceiptDataResolver::class,
        invalidatedBy: [PageData::SignInReceipts],
        subjectRequest: SignInReceiptRequest::class,
    )]
    public LiveProp|SignInReceiptData|null $signInReceipt;

    /**
     * The accounts page, with the request and the account list it reads.
     */
    public function __construct(
        #[DataResolver(AccountsBackDataResolver::class)]
        public readonly string|null $back,
        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $accounts,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Accounts';
    }

    protected function query(): Builder
    {
        return Account::query()->byLabel();
    }

    protected function itemsOf(Collection $items): array
    {
        $accounts = array_values($items->all());
        $accountIds = array_column($accounts, 'id');
        $sessions = AccountSessionUsageResolver::of($accountIds)->resolve();
        $records = $this->accounts->recordsOf($accounts, $sessions);

        return array_map($this->itemOf(...), $records);
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Accounts)];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Accounts, 'No accounts yet', 'Agents run on an account. Add one so they can start work.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Accounts,
            'Accounts',
            'Choose an account to see its sign-in and defaults, or add another.',
        );
    }

    protected function actions(): PageActionSetData
    {
        $address = route('accounts.new', [], false);
        $add = PageActionData::visit('Add account', $address);

        return PageActionSetData::led($add, $this->backActions());
    }

    /**
     * The way back to the page that sent the owner here to add an account, when one did.
     *
     * @return list<PageActionData>
     */
    private function backActions(): array
    {
        if ($this->back === null) {
            return [];
        }

        return [PageActionData::visit('Back to the accounts', $this->back, Icon::Back)];
    }

    protected function itemComponent(): string
    {
        return 'pages/accounts/partials/AccountItem';
    }

    private function itemOf(AccountSummaryData $account): AccountListItemData
    {
        $href = route(AccountShowPage::ROUTE, ['account' => $account->id], false);

        return new AccountListItemData($account->id, $account->label, $href, $account);
    }
}
