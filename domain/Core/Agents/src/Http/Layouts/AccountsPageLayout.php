<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\Http\Resolvers\AccountCardsResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The accounts agents work on, a card for each, and a card that adds one.
 */
#[Dialog(AddAccountDialog::class)]
abstract class AccountsPageLayout extends PageObject implements Screen
{
    /**
     * The least time between two reloads of the cards: every use of tokens changes them while agents work.
     */
    private const int RELOAD_PAUSE_MILLISECOND_MINIMUM = 10_000;

    /**
     * @var list<AccountCardData>
     */
    #[DataCollectionOf(AccountCardData::class)]
    #[DataResolver(AccountCardsResolver::class, reloadSignals: [
        AccountEvent::class,
        AgentEvent::class,
        DriverRunStateEvent::class,
    ], reloadPauseMilliseconds: new Some(self::RELOAD_PAUSE_MILLISECOND_MINIMUM))]
    public LiveProp|array $accounts;

    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * The action of the last card, which opens the add account dialog.
     */
    #[Computed]
    public ClosureLazy|PageActionData $addAction {
        get => Lazy::closure(fn (): PageActionData => AddAccountDialogData::addAction());
    }

    /**
     * What the page says while there is no account.
     */
    #[Computed]
    public ClosureLazy|string $emptyLine {
        get => Lazy::closure(fn (): string => __('agents.accounts.empty'));
    }

    /**
     * What the last card says below its name.
     */
    #[Computed]
    public ClosureLazy|string $addLine {
        get => Lazy::closure(fn (): string => __('agents.accounts.add_line'));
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
