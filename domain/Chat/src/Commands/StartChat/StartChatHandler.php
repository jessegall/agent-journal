<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ActorIds;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\StartChatData;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Dto\ChatStartRequest;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Chat\Jobs\MarkStartedChat;
use Domain\Chat\Support\ChatsBeingStarted;
use Domain\Chat\Support\ChatStartReceipts;
use Domain\Chat\Support\NewAgentChoices;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\InboxMemberFilters;
use Generator;
use Illuminate\Support\Collection;

#[Handles(StartChatCommand::class)]
final readonly class StartChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private NewAgentChoices $choices,
        private ProjectChoiceReader $projects,
        private ActorResolver $actors,
        private CurrentActor $current,
        private CommandBus $commands,
        private CurrentRun $run,
        private AccountProviderRegistry $providers,
        private PresentProviders $present,
        private AccountsApi $accounts,
        private ChatStartReceipts $receipts,
        private AccountChooser $chooser,
        private ChatsBeingStarted $starting,
    ) {}

    /**
     * Creates the chat as the user and writes the first message in it as the agent, which is no member: what the user
     * writes there reaches only the new agent. The same request under one key gives back the chat it started before.
     *
     * @param  StartChatCommand  $command
     * @param  Actor  $actor
     * @param  StartChatData  $data
     * @return Generator<int, MarkStartedChat, mixed, StartedChatData>
     */
    public function handle(StartChatCommand $command, Actor $actor, StartChatData $data): Generator
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($actor->actorId()))->get();
        $account = $this->accounts->findOrFailById($agent->accountId);
        $user = $this->userOf($command->inboxId, $account)->getOrThrow(ChatStartRefused::withoutUser());
        $request = Option::given($data->requestKey)->map(ChatStartRequest::ofAgent(?, $command));

        foreach ($this->receipts->previousOf($actor, $user, $request) as $previous) {
            return $previous;
        }

        $create = $this->createCommandOf($agent, $account, $user, $data, $command->inboxId);

        $chat = $this->current->actingAs(
            $user->actorId(),
            fn (): StartedChatData => $this->commands->dispatch($create),
        );

        $inboxId = $chat->inbox->id;

        $this->starting->add($inboxId);

        $typed = new Some(MessageCopy::typedOnPage());

        $this->inboxes->send($inboxId, $data->message, copy: $typed);

        $this->receipts->keep($actor, $chat, $request);

        yield new MarkStartedChat($inboxId, $data->title, $this->run->origin());

        return $chat;
    }

    /**
     * The account the new agent runs on: the first with usage left among the drivers of the choice, taking that of the
     * agent that starts the chat before the newest the user may use. No container can use an account that is signed in
     * on the user's own machine.
     *
     * @param  AgentChoice  $choice
     * @param  AccountContract  $account
     * @param  Collection<string, covariant AccountContract>  $allowed  what the user may use, the newest first
     * @return AccountContract
     */
    private function accountFor(AgentChoice $choice, AccountContract $account, Collection $allowed): AccountContract
    {
        $held = $allowed->reject(static fn (AccountContract $one): bool => $one->isLocal);

        $candidates = array_map(
            static fn (AgentChoice $one): array => self::accountsOf($one->driver, $account, $held),
            $choice->all(),
        );

        return $this->chooser->chosen($candidates)
            ->getOrThrow(ChatStartRefused::withoutHeldAccount($choice->driver->label()));
    }

    /**
     * The accounts of the provider the new agent can run on, that of the agent that starts the chat first.
     *
     * @param  AccountProvider  $provider
     * @param  AccountContract  $account
     * @param  Collection<string, AccountContract>  $held  what the journal holds that the user may use, the newest first
     * @return list<AccountContract>
     */
    private static function accountsOf(AccountProvider $provider, AccountContract $account, Collection $held): array
    {
        $offered = $held
            ->filter(static fn (AccountContract $one): bool => $one->provider->equals($provider))
            ->values()
            ->all();

        if ($account->isLocal || ! $provider->equals($account->provider) || ! $held->has($account->id)) {
            return $offered;
        }

        return [$account, ...$offered];
    }

    /**
     * The command that creates the chat, on the driver, model and effort of the profile, or else of the agent that
     * starts it, where none was chosen.
     *
     * @param  AgentContract  $agent
     * @param  AccountContract  $account
     * @param  Actor  $user
     * @param  StartChatData  $data
     * @param  string  $inboxId
     * @return CreateChatCommand
     */
    private function createCommandOf(
        AgentContract $agent,
        AccountContract $account,
        Actor $user,
        StartChatData $data,
        string $inboxId,
    ): CreateChatCommand {
        $ofAgent = new AgentChoice($account->provider, $agent->model->key(), $agent->effort->key());

        $choices = NewAgentChoices::chosenProfile(Option::given($data->profile));
        $allowed = $this->accounts->findMany(AccountFilters::allowedFor($user->actorId()));

        $choice = $this->choices->runsOn($choices)
            ->getOrElse($ofAgent)
            ->with(
                $this->providers,
                $this->present->forActor($user->actorId(), new Some($allowed)),
                model: Option::given($data->model),
                effort: Option::given($data->effort),
            );

        $machine = Option::given($data->machine);

        if ($machine->isDefined()) {
            $accountId = $account->id;
        } else {
            $chosen = $this->accountFor($choice, $account, $allowed);
            $accountId = $chosen->id;
            $choice = $choice->on($chosen->provider)->get();
        }

        $chat = CreateChatData::new($data->title, $choice->model, $choice->effort);
        $project = Option::given($data->project)->map($this->projects->requireOffered(...));

        return new CreateChatCommand(
            $accountId,
            $chat,
            $project,
            choices: $choices,
            machine: $machine,
            sourceInbox: new Some($inboxId),
            agentChoice: new Some($choice),
            accountWasChosen: $machine->isEmpty(),
        );
    }

    /**
     * The user the agent works for in the chat, in a group the first who may use its account; none in a chat of agents
     * alone, such as that of a child agent.
     *
     * @param  string  $inboxId
     * @param  AccountContract  $account
     * @return Option<Actor>
     */
    private function userOf(string $inboxId, AccountContract $account): Option
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $users = new UserActorType()->among($memberIds);

        $allowed = array_filter($users, static fn (string $id): bool => $account->isForEveryone
            || $account->ownerActorId === $id || in_array($id, $account->userIds, true));

        return Option::fromArraysValue([...$allowed, ...$users], 0)->map($this->actors->actorOf(...));
    }
}
