<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object every accounts page extends: the accounts agents run on and the Add account action in the header.
 *
 * @extends ListPageLayout<Account>
 */
abstract class AccountsPageLayout extends ListPageLayout
{
    /**
     * The sign-in this tab started, which the add account dialog follows; none before it started one.
     *
     * @var list<AccountLoginResource>
     */
    #[DataCollectionOf(AccountLoginResource::class)]
    #[DataResolver(AccountLoginsResolver::class, invalidatedBy: [AccountLoginEvent::class])]
    public LiveProp|array $accountLogins;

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
    final protected function query(): ListQuery
    {
        return new ListQuery(Account::query()->newestFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultEvents(): array
    {
        return [
            AccountEvent::class,
            AccountLoginEvent::class,
        ];
    }

    /**
     * Draws an account as a list item with its name and provider.
     *
     * @param  Account  $record
     * @return ListPageItemData
     */
    #[Override]
    final protected function itemOf(Model $record): ListPageItemData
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

        return $item->withContextMenu(AccountMenu::markOf($record->id));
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
        return [
            AddAccountDialogData::pageDialog(),
        ];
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
