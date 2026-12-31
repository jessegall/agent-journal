<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages\Setups;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\ConnectedAccountData;
use Domain\Core\Agents\Http\Requests\SetupAccountsRequest;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Domain\Core\Agents\Http\Resolvers\ConnectedAccountsResolver;
use Inertia\LiveProp;
use Inertia\Support\Header;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that asks which program agents run, and signs in to it.
 */
#[TypeScript]
#[PageRequest(SetupAccountsRequest::class)]
#[Route('/setup/accounts', 'setup.accounts', [RecordSetupStep::class])]
final class AccountsSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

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
     * Where the step goes once an account is connected.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => $this->stageAfter());
    }

    /**
     * A user who already has an account is not asked again when the step is opened.
     */
    #[Override]
    public function redirection(): Option
    {
        if ($this->request->headers->has(Header::PARTIAL_COMPONENT)) {
            return new None();
        }

        $actorId = $this->current->actor()->actorId();

        if (! $this->request->has('login') && Account::query()->allowedFor($actorId)->exists()) {
            return new Some($this->stageAfter());
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isWide(): bool
    {
        return true;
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
}
