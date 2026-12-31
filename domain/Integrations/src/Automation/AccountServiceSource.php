<?php

declare(strict_types=1);

namespace Domain\Integrations\Automation;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ServiceSource;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ServiceState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Commands\TryServiceAgain\TryServiceAgainCommand;
use Domain\Integrations\Dto\ServiceChoice;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Support\ServiceChoiceReader;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\AgentServiceLimitReader;
use Override;

/**
 * The integrations of the owner of a chat, as an automation in that chat can use them: what they connected, and what an
 * agent proposed there and still waits for a sign-in.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AccountServiceSource implements ServiceSource
{
    public function __construct(
        private InboxesApi $inboxes,
        private NamedAccountFinder $named,
        private ServiceChoiceReader $choices,
        private CurrentActor $current,
        private AgentServiceLimitReader $limits,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offeredIn(RecordReference $home): array
    {
        $accounts = $this->standingsById($this->accountsOf($home)->orderBy('number'), $home);
        $proposals = $this->proposalsIn($home)->newestFirst()->get()->map(self::standingOfProposal(...));

        return [...array_values($accounts), ...$proposals->values()->all()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standingsOf(array $references, RecordReference $home): array
    {
        $accountIds = $this->named->idsOf($references);
        $accounts = $this->standingsById($this->accountsOf($home)->whereKey(array_values($accountIds)), $home);
        $standings = [];

        foreach ($accountIds as $reference => $accountId) {
            if (array_key_exists($accountId, $accounts)) {
                $standings[$reference] = $accounts[$accountId];
            }
        }

        $proposalIds = NamedAccountFinder::idsNaming(IntegrationProposal::class, $references);
        $proposals = $this->proposalsIn($home)->whereKey(array_values($proposalIds))->get();

        foreach ($proposals->map(self::standingOfProposal(...)) as $standing) {
            $standings[$standing->reference->get()] = $standing;
        }

        return $standings;
    }

    /**
     * {@inheritDoc}
     *
     * One the owner gave another name is found by its address, such as mcp.sentry.dev for Sentry.
     */
    #[Override]
    public function missingNamed(string $name, RecordReference $home): ServiceStanding
    {
        $accounts = $this->accountsOf($home)->orderBy('number')->get();

        foreach (Option::fromValue($accounts->first(self::isAt(?, $name))) as $account) {
            return self::standingOf($account, $home, isSilent: false);
        }

        $choice = $this->choices->named($name);

        return new ServiceStanding(
            new None(),
            $name,
            $choice->map(static fn (ServiceChoice $service): Icon => $service->icon)->getOrElse(Icon::Connections),
            ServiceState::NotConnected,
            false,
            0,
            $this->ownerIdsOf($home)[0] ?? '',
            $this->connectAddress(),
            new Some($this->connectActionOf($choice)),
        );
    }

    /**
     * The button that connects the service on the page itself; for one that is not built in it goes to Integrations.
     *
     * @param  Option<ServiceChoice>  $choice
     * @return PageActionData
     */
    private function connectActionOf(Option $choice = new None()): PageActionData
    {
        $label = __('integrations.automation.connect');

        return $choice
            ->map(static fn (ServiceChoice $service): DialogReferenceData => $service->dialog)
            ->map(PageActionData::dialog($label, ?))
            ->getOrCall(fn (): PageActionData => PageActionData::visit($label, $this->connectAddress()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connectAddress(): string
    {
        return route('integrations.index');
    }

    /**
     * The accounts of the owner of the chat; none outside a chat, and none in a chat without an owner.
     *
     * @param  RecordReference  $home
     * @return ModelQuery<IntegrationAccount>
     */
    private function accountsOf(RecordReference $home): ModelQuery
    {
        $accounts = IntegrationAccount::query()->forOwners($this->ownerIdsOf($home))->loadingDescribedService();

        foreach ($this->current->actingId() as $actorId) {
            foreach ($this->limits->limitOf($actorId)->listedIds() as $listedIds) {
                $accounts->whereKey($listedIds);
            }
        }

        return $accounts;
    }

    /**
     * What agents proposed to the owner of the chat in it, and what still waits for the answer.
     *
     * @param  RecordReference  $home
     * @return ModelQuery<IntegrationProposal>
     */
    private function proposalsIn(RecordReference $home): ModelQuery
    {
        return IntegrationProposal::query()->newFor($this->ownerIdsOf($home), $home->id);
    }

    /**
     * The owner of the chat.
     *
     * @param  RecordReference  $home
     * @return list<string>
     */
    private function ownerIdsOf(RecordReference $home): array
    {
        if (! $home->isOf(Inbox::class)) {
            return [];
        }

        foreach ($this->inboxes->findById($home->id) as $chat) {
            return [...$chat->ownerActorId];
        }

        return [];
    }

    /**
     * How each of the accounts stands for the chat, by its id.
     *
     * @param  ModelQuery<IntegrationAccount>  $query
     * @param  RecordReference  $home
     * @return array<string, ServiceStanding>
     */
    private function standingsById(ModelQuery $query, RecordReference $home): array
    {
        $accounts = $query->get()->keyBy('id');

        $silent = IntegrationCall::query()->newestOfAccounts($accounts->pluck('id')->map(strval(...))->values()->all())
            ->withOutcome(CallOutcome::NoAnswer)
            ->pluck('account_id')
            ->all();

        return $accounts
            ->map(static fn (IntegrationAccount $account): ServiceStanding => self::standingOf(
                $account,
                $home,
                in_array($account->id, $silent, true),
            ))
            ->all();
    }

    /**
     * The account as an automation in the chat finds it.
     */
    private static function standingOf(
        IntegrationAccount $account,
        RecordReference $home,
        bool $isSilent,
    ): ServiceStanding {
        $service = $account->describedService;
        $reference = RecordReference::to(IntegrationAccount::class, $account->id);
        $state = self::stateOf($account, $home, $isSilent);
        $href = route('integrations.show', ['integration' => $account->id]);
        $action = self::actionOn($state, $href, $home->id, Option::fromValue($service));

        return new ServiceStanding(
            new Some($reference->toText()),
            $account->displayName(),
            $account->icon(),
            $state,
            $service?->definition->hasWrites() ?? false,
            $service->version ?? 0,
            $account->owner_actor_id,
            $href,
            $action,
            $account->image(),
        );
    }

    /**
     * What helps an account in the state further; none for one that works.
     *
     * @param  ServiceState  $state
     * @param  string  $href
     * @param  string  $chatId
     * @param  Option<DescribedService>  $service
     * @return Option<PageActionData>
     */
    private static function actionOn(
        ServiceState $state,
        string $href,
        string $chatId,
        Option $service = new None(),
    ): Option {
        if ($state->is(ServiceState::SignInNeeded)) {
            return new Some(PageActionData::visit(__('integrations.automation.sign_in'), $href));
        }

        return $service->flatMap(self::serviceActionOn($state, $chatId, ?));
    }

    /**
     * What helps a described service in the state further: turning it on in the chat, or trying it again.
     *
     * @param  ServiceState  $state
     * @param  string  $chatId
     * @param  DescribedService  $service
     * @return Option<PageActionData>
     */
    private static function serviceActionOn(ServiceState $state, string $chatId, DescribedService $service): Option
    {
        if ($state->is(ServiceState::Elsewhere)) {
            $useHere = PageActionData::ofCommand(
                __('integrations.automation.use_here'),
                SetChatAccountCommand::class,
                $service->account_id,
                [
                    'inboxId' => $chatId,
                    'access' => ChatAccountAccess::NeedsApproval,
                ],
            );

            return new Some($useHere);
        }

        if ($state->is(ServiceState::NoAnswer) && $service->canReadPlainly()) {
            $tryAgain = PageActionData::ofCommand(
                __('integrations.automation.try_again'),
                TryServiceAgainCommand::class,
                $service->id,
            );

            return new Some($tryAgain);
        }

        return new None();
    }

    /**
     * How far the account is: a sign-in it still needs goes before that it is used elsewhere, or gave no answer.
     */
    private static function stateOf(
        IntegrationAccount $account,
        RecordReference $home,
        bool $isSilent,
    ): ServiceState {
        $isSignedIn = $account->readiness()->isOneOf(IntegrationReadiness::Connected, IntegrationReadiness::Ready);

        return match (true) {
            $account->isSigningIn() => ServiceState::SigningIn,
            ! $isSignedIn => ServiceState::SignInNeeded,
            $account->describedService !== null && $account->isOffIn($home->id) => ServiceState::Elsewhere,
            $isSilent => ServiceState::NoAnswer,
            default => ServiceState::Connected,
        };
    }

    /**
     * What an agent proposed, which its owner still has to sign in to.
     */
    private static function standingOfProposal(IntegrationProposal $proposal): ServiceStanding
    {
        $reference = RecordReference::to(IntegrationProposal::class, $proposal->id);
        $href = route('integrations.proposals.show', ['proposal' => $proposal->id]);

        return new ServiceStanding(
            new Some($reference->toText()),
            $proposal->name,
            Icon::Connections,
            ServiceState::SignInNeeded,
            false,
            0,
            $proposal->decider_actor_id,
            $href,
            new Some(PageActionData::visit(__('integrations.automation.sign_in'), $href)),
        );
    }

    /**
     * Whether the account is at an address with the name.
     */
    private static function isAt(IntegrationAccount $account, string $name): bool
    {
        return $account->isAtAddressWith($name);
    }
}
