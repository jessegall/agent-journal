<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountSummaryData;
use App\Accounts\Models\Account;
use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Accounts\Resolvers\AccountsBackResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\View\Accounts\AccountListItemData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Accounts page: the owner's accounts a page at a time, each drawn by the account row with its driver, usage and
 * sign-in state. What fills the slot beside the list is each page's own: where to start, the add-account sign-in, or
 * one account.
 *
 * @extends ListPage<Account>
 */
#[TypeScript]
abstract class AccountsPage extends ListPage
{
    public const string COMPONENT = 'accounts/Index';

    /**
     * The accounts page, with the request and the account list it reads.
     */
    public function __construct(
        #[Resolver(AccountsBackResolver::class)]
        public readonly string|null $back,
        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $accounts,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * What the sign-in service changes while the page is open: an attempt that waits for its answer or ends, an
     * account signed in, checked or removed.
     *
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return [
            'accounts',
            'target',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        $receipts = PageData::SignInReceipts;

        return [$receipts->value => $live->version($receipts)];
    }

    protected function title(): string
    {
        return 'Accounts';
    }

    protected function query(): Builder
    {
        return $this->accounts->query();
    }

    protected function rowsOf(Collection $items): array
    {
        return array_map($this->rowOf(...), $this->accounts->rowsOf(array_values($items->all())));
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

    protected function rowComponent(): string
    {
        return 'pages/accounts/partials/AccountRow';
    }

    private function rowOf(AccountSummaryData $account): AccountListItemData
    {
        $href = route(AccountShowPage::ROUTE, ['account' => $account->id], false);

        return new AccountListItemData($account->id, $account->label, $href, $account);
    }
}
