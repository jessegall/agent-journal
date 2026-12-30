<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages\Setups;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\ConnectedAccountData;
use Domain\Core\Agents\Http\Requests\SetupAccountsRequest;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Domain\Core\Agents\Http\Resolvers\ConnectedAccountsResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's accounts step: sign in to a driver so agents can run on the server, and see the accounts connected.
 */
#[TypeScript]
#[PageRequest(SetupAccountsRequest::class)]
#[Route('/setup/accounts', 'setup.accounts', [RecordSetupStep::class])]
final class AccountsSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Computed]
    public ClosureLazy|string $skipLabel {
        get => Lazy::closure(fn (): string => __('agents.pages.setups.accounts.skip_label'));
    }

    #[Computed]
    public ClosureLazy|string $connectedState {
        get => Lazy::closure(fn (): string => __('agents.pages.setups.accounts.connected_state'));
    }

    #[Computed]
    public ClosureLazy|string $anotherLabel {
        get => Lazy::closure(fn (): string => __('agents.pages.setups.accounts.another_label'));
    }

    #[Computed]
    public ClosureLazy|string $continueLabel {
        get => Lazy::closure(fn (): string => __('agents.pages.setups.accounts.continue_label'));
    }

    /**
     * The sign-in this tab started; none before it started one.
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
     * Signing in: its texts and the providers it offers.
     */
    #[DataResolver(AddAccountDialogDataResolver::class)]
    public ClosureLazy|AddAccountDialogData $addAccount;

    /**
     * The step once an account is connected.
     */
    #[Computed]
    public ClosureLazy|SetupStepLayoutData $connectedLayout {
        get => Lazy::closure($this->buildConnectedLayout(...));
    }

    /**
     * Every account as its name and the driver it is for, reloaded as a sign-in changes.
     *
     * @var LiveProp|list<array{name: string, driver: string}>
     */
    #[Computed]
    public LiveProp|array $accounts {
        get => DataResolver::liveReadOf($this->readAccounts(...), [AccountLoginEvent::class]);
    }

    /**
     * Where Skip for now and Continue go: the setup's last step.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => $this->stageAfter());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Accounts';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('agents.pages.setups.accounts.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('agents.pages.setups.accounts.line');
    }

    /**
     * The step that shows the accounts connected.
     */
    private function buildConnectedLayout(): SetupStepLayoutData
    {
        return SetupStepLayoutData::ofHeading(
            __('agents.pages.setups.accounts.build_connected_layout.title'),
            __('agents.pages.setups.accounts.build_connected_layout.line'),
            false,
        );
    }

    /**
     * Every account as its name and the driver it is for.
     *
     * @return list<array{name: string, driver: string}>
     */
    private function readAccounts(): array
    {
        return Account::query()
            ->allowedFor($this->current->actor()->actorId())
            ->get()
            ->map(self::accountLine(...))->values()->all();
    }

    /**
     * An account as its name and the driver it is for.
     *
     * @param  Account  $account
     * @return array{name: string, driver: string}
     */
    private static function accountLine(Account $account): array
    {
        return [
            'name' => $account->label,
            'driver' => $account->provider->label(),
        ];
    }
}
