<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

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
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The accounts agents run on, each with its provider, and the Add account action in the header.
 *
 * @extends ListPageLayout<Account>
 */
#[TypeScript]
final class AccountsIndexPage extends ListPageLayout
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
    public function component(): string
    {
        return 'agents/Index';
    }

    /**
     * The title of the accounts list.
     */
    protected function title(): string
    {
        return 'Accounts';
    }

    protected function query(): ListQuery
    {
        return new ListQuery(Account::query()->newestFirst());
    }

    /**
     * Draws an account as a list item with its name and provider.
     *
     * @param  Account  $record
     * @return ListPageItemData
     */
    protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('accounts.index');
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
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Accounts,
            'title' => 'No accounts yet',
            'text' => 'An account is the Claude or Codex login agents run on.',
        ]);
    }

    /**
     * Adding an account, in the header's top right.
     */
    protected function actions(): PageActionSetData
    {
        return AddAccountDialogData::headerActions();
    }

    protected function listHref(): string
    {
        return route('accounts.index');
    }

    /**
     * No start state: accounts open nothing beside the list.
     *
     * @return Option<PageNoticeData>
     */
    protected function startNotice(): Option
    {
        return None::create();
    }
}
