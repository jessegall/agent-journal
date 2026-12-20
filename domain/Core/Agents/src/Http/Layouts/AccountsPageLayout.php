<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\ConnectedAccountData;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Http\Resolvers\AccountCardsResolver;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Domain\Core\Agents\Http\Resolvers\ConnectedAccountsResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The accounts agents work on, a card for each, and a card that adds one.
 */
abstract class AccountsPageLayout extends PageObject implements Screen
{
    /**
     * @var list<AccountCardData>
     */
    #[DataCollectionOf(AccountCardData::class)]
    #[DataResolver(AccountCardsResolver::class, reloadSignals: [
        AccountEvent::class,
        AgentEvent::class,
        DriverRunEvent::class,
    ])]
    public LiveProp|array $accounts;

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
     * The add account dialog the last card opens.
     */
    #[DataResolver(AddAccountDialogDataResolver::class)]
    public ClosureLazy|AddAccountDialogData $addAccount;

    #[Computed]
    public string $title {
        get => $this->title();
    }

    /**
     * The action of the last card, which opens the add account dialog.
     */
    #[Computed]
    public ClosureLazy|PageActionData $addAction {
        get => Lazy::closure(fn (): PageActionData => AddAccountDialogData::addAction());
    }

    /**
     * What the last card says below its name.
     */
    #[Computed]
    public string $addLine {
        get => __('agents.accounts.add_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function component(): string
    {
        return 'accounts/Index';
    }

    /**
     * {@inheritDoc}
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
    final public function menuGroups(): array
    {
        return [MenuGroupData::ofActions('new', [AddAccountDialogData::addAction()])];
    }
}
