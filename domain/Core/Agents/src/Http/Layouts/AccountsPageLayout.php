<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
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
     * The viewer's newest provider login, which the add account dialog follows while it runs.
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
     * The page's Inertia component, the agents page's, which draws any list page with the Add account action.
     */
    final public function component(): string
    {
        return 'agents/Index';
    }

    /**
     * The title of the accounts list.
     */
    final protected function title(): string
    {
        return 'Accounts';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Account::query()->newestFirst());
    }

    /**
     * Draws an account as a list item with its name and provider.
     *
     * @param  Account  $record
     * @return ListPageItemData
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('accounts.show', $record->id);
        $line = $record->provider->label();

        return ListPageItemData::from([
            'key' => $record->id,
            'label' => $record->label,
            'line' => $line,
            'href' => $href,
            'icon' => Icon::Accounts,
        ]);
    }

    /**
     * The notice shown when there are no accounts.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Accounts,
            'title' => 'No accounts yet',
            'text' => 'An account is the Claude or Codex login agents run on. Connect one and your agents can start.',
        ]);
    }

    /**
     * Adding an account, in the header's top right.
     */
    final protected function actions(): PageActionSetData
    {
        return AddAccountDialogData::headerActions();
    }

    final protected function listHref(): string
    {
        return route('accounts.index');
    }
}
