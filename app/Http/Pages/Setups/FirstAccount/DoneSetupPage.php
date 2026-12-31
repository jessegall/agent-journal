<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\SetupRegistry;
use App\Http\Data\TerminalProgramData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupWhereData;
use App\Http\Requests\SetupDoneRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Support\ElsewhereCard;
use App\Http\Support\NetworkVisit;
use App\Models\User;
use Illuminate\Routing\Router;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's last step: the account exists, and the user chooses where the first chat runs.
 */
#[TypeScript]
#[Route('/setup/done', 'setup.done', ['auth', RecordSetupStep::class])]
#[PageRequest(SetupDoneRequest::class)]
final class DoneSetupPage extends SetupStepPageLayout
{
    /**
     * The route of the terminal's step, which only a journal with chats serves.
     */
    private const string TERMINAL_ROUTE = 'setup.connect.local';

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(AccountProviderRegistry::class)]
    public AccountProviderRegistry $providers;

    #[Hidden, FromContainer(ElsewhereCard::class)]
    public ElsewhereCard $elsewhere;

    #[Hidden, FromContainer(NetworkVisit::class)]
    public NetworkVisit $visit;

    #[Hidden, FromContainer(Router::class)]
    public Router $router;

    /**
     * The two cards of where the first chat runs; none where the setup that follows offers no choice.
     *
     * @var ClosureLazy|Option<SetupWhereData>
     */
    #[Computed]
    public ClosureLazy|Option $where {
        get => Lazy::closure(fn (): Option => $this->whereCards());
    }

    /**
     * Where Continue goes when there are no cards.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => $this->welcomeHref());
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Done';
    }

    /**
     * Over the home network no command can be given, so the step is passed over for the one that asks for the code.
     */
    #[Override]
    public function redirection(): Option
    {
        if ($this->visit->isFromNetwork() && $this->welcome()->isDefined()) {
            return new Some($this->welcomeHref());
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.setups.first_account.done.title', ['first_name' => $this->firstName()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        if ($this->offersCards()) {
            return __('core.pages.setups.first_account.done.question');
        }

        return __('core.pages.setups.first_account.done.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        if ($this->offersCards()) {
            return new None();
        }

        return new Some(SetupActionData::from(['label' => __('core.pages.setups.first_account.done.primary.label')]));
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
     * Whether the step asks where the first chat runs: a setup follows and the terminal has a step in it.
     */
    private function offersCards(): bool
    {
        return $this->welcome()->isDefined() && $this->router->has(self::TERMINAL_ROUTE);
    }

    /**
     * The cards and the way past them.
     *
     * @return Option<SetupWhereData>
     */
    private function whereCards(): Option
    {
        if (! $this->offersCards()) {
            return new None();
        }

        return $this->welcome()->map(fn (Setup $welcome): SetupWhereData => SetupWhereData::from([
            'terminals' => array_map(TerminalProgramData::ofProvider(...), $this->providers->all()),
            'elsewhere' => $this->elsewhere->card(),
            'terminalHref' => route(self::TERMINAL_ROUTE),
            'elsewhereHref' => $welcome->hrefOf(1),
            'lookAround' => SetupActionData::skip($welcome),
        ]));
    }

    /**
     * The setup that follows the first account, while it is offered.
     *
     * @return Option<Setup>
     */
    private function welcome(): Option
    {
        return $this->setups->find(SetupRegistry::WELCOME);
    }

    /**
     * The first stage of the welcome setup; home while it is not offered.
     */
    private function welcomeHref(): string
    {
        return $this->welcome()->map(static fn (Setup $setup): string => $setup->hrefOf(1))->getOrElse(route('home'));
    }

    /**
     * The first name of the user who set up the journal.
     */
    private function firstName(): string
    {
        return User::ofActor($this->current->actor())->first_name;
    }
}
