<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListData;
use App\Accounts\Data\AccountRowData;
use App\Accounts\Models\Account;
use App\Http\Pages\Accounts\Resolvers\AccountIdResolver;
use App\Http\Pages\Accounts\Resolvers\AccountReaderResolver;
use App\Http\Pages\Accounts\Resolvers\AccountsBackResolver;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Requests\Profiles\AccountsRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Http\View\Accounts\AccountListRowData;
use App\Http\View\Accounts\AccountReader;

/**
 * The Accounts page: the owner's accounts a page at a time, each drawn by the account row with its driver, usage and
 * sign-in state; Add account opens the sign-in beside the list, and choosing an account reads it there.
 *
 * @extends ListPage<Account>
 */
#[TypeScript]
final class AccountsPage extends ListPage
{
    /**
     * The sign-in beside the list, while Add account is open.
     */
    #[Computed]
    public AccountListData|null $addForm {
        get => $this->request->isAdding() ? $this->accounts->addForm() : null;
    }

    public function __construct(
        #[Resolver(AccountIdResolver::class)]
        public readonly string|null $chosen,
        #[Resolver(AccountsBackResolver::class)]
        public readonly string|null $back,
        #[Resolver(AccountReaderResolver::class)]
        public readonly AccountReader|Optional $reader,
        #[Hidden, FromContainer(AccountsRequest::class)]
        public readonly AccountsRequest $request,
        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $accounts,
    ) {}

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
        $address = route('accounts.accounts', ['add' => 1], false);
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

    protected function selectedKey(): string|null
    {
        return $this->chosen;
    }

    protected function rowComponent(): string
    {
        return 'profiles/pages/accounts/partials/AccountRow';
    }

    private function rowOf(AccountRowData $account): AccountListRowData
    {
        $href = route('accounts.account', ['account' => $account->id], false);

        return new AccountListRowData($account->id, $account->label, $href, $account);
    }
}
