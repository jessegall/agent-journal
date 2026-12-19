<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\UsageData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\ConnectedAccountData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Domain\Core\Agents\Http\Resolvers\ConnectedAccountsResolver;
use Domain\Core\Agents\Models\Agent;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object every accounts page extends: the accounts agents run on and the Add account action in the header.
 *
 * @extends ListPageLayout<Account>
 */
abstract class AccountsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(DriverRunStore::class)]
    public DriverRunStore $runs;

    /**
     * The sign-in this tab started, which the add account dialog follows; none before it started one.
     *
     * @var list<AccountLoginResource>
     */
    #[DataCollectionOf(AccountLoginResource::class)]
    #[DataResolver(AccountLoginsResolver::class, reloadSignals: [AccountLoginEvent::class])]
    public LiveProp|array $accountLogins;

    /**
     * The account the sign-in this tab started connected, which the dialog lets the user name; none before.
     *
     * @var list<ConnectedAccountData>
     */
    #[DataCollectionOf(ConnectedAccountData::class)]
    #[DataResolver(ConnectedAccountsResolver::class, reloadSignals: [AccountLoginEvent::class, AccountEvent::class])]
    public LiveProp|array $connectedAccounts;

    /**
     * The add account dialog the header's Add account action opens.
     */
    #[DataResolver(AddAccountDialogDataResolver::class)]
    public ClosureLazy|AddAccountDialogData $addAccount;

    /**
     * The title of the accounts list.
     */
    #[Override]
    final public function title(): string
    {
        return __('agents.accounts.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Account::query()->newestFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [AccountEvent::class, AccountLoginEvent::class, DriverRunEvent::class];
    }

    /**
     * Draws an account as a list item with its name and provider, and how full the context is of the agent working on it.
     *
     * @param  Account  $record
     * @return ListPageItemData
     */
    #[Override]
    final protected function itemOf(object $record): ListPageItemData
    {
        $href = route('accounts.show', $record->id);
        $line = $record->provider->label();

        $item = ListPageItemData::from([
            'key' => $record->id,
            'label' => $record->label,
            'line' => $line,
            'href' => $href,
            'icon' => Icon::Accounts,
        ]);

        $shown = $this->contextUsageOf($record)->map($item->withUsageBar(...))->getOrElse($item);

        return $shown->withContextMenu(MenuReferenceData::to(AccountMenu::class, $record->id));
    }

    /**
     * How full the context is of the newest working agent on the account; none while no agent on it reports one.
     *
     * @param  Account  $account
     * @return Option<UsageData>
     */
    private function contextUsageOf(Account $account): Option
    {
        $actorIds = Agent::query()->onAccount($account->id)->pluck('actor_id')->map(strval(...))->values()->all();

        return $this->runs->contextPercentOf($actorIds)->map(UsageData::ofContext(...));
    }

    /**
     * The notice shown when there are no accounts.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Accounts,
            'title' => __('agents.accounts.empty_notice.title'),
            'text' => __('agents.accounts.empty_notice.text'),
        ]);
    }

    /**
     * Adding an account, in the header's top right.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        return AddAccountDialogData::headerActions();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('accounts.index');
    }

    /**
     * The dialog that signs in to a new account.
     */
    #[Override]
    final protected function dialogs(): array
    {
        return [AddAccountDialogData::pageDialog()];
    }

    /**
     * What the card for the primary action says it does.
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('agents.accounts.way_line');
    }
}
