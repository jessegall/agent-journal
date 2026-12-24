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
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\StartChatData;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Chat\Jobs\MarkStartedChat;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentChoice;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Generator;
use Spatie\LaravelData\Optional;

#[Handles(StartChatCommand::class)]
final readonly class StartChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ProfilesApi $profiles,
        private ActorResolver $actors,
        private CurrentActor $current,
        private CommandBus $commands,
        private CurrentRun $run,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Creates the chat as the user, and leaves it once the first message is in it, so what the user writes there reaches
     * only the new agent.
     *
     * @param  StartChatCommand  $command
     * @param  Actor  $actor
     * @param  StartChatData  $data
     * @return Generator<int, MarkStartedChat, mixed, StartedConversationData>
     */
    public function handle(StartChatCommand $command, Actor $actor, StartChatData $data): Generator
    {
        $agent = $this->agents->findMany(AgentFilters::forActors($actor->actorId()))->sole();
        $user = $this->userOf($command->inboxId, $agent->accountId)->getOrThrow(ChatStartRefused::withoutUser());
        $profile = self::suppliedText($data->profile)->map($this->profiles->findOrFailById(...));
        $create = $this->createCommandOf($agent, $user, $data, $profile);

        $conversation = $this->current->actingAs(
            $user->actorId(),
            fn (): StartedConversationData => $this->commands->dispatch($create),
        );

        $inboxId = $conversation->inbox->id;

        $this->inboxes->addMember($inboxId, $actor->actorId());

        $this->inboxes->send($inboxId, $data->message);

        $this->inboxes->removeMember($inboxId, $actor->actorId());

        yield new MarkStartedChat($inboxId, $data->title, $this->run->origin());

        return $conversation;
    }

    /**
     * The account the new agent runs on: that of the agent that starts the chat, or else the newest the user may use.
     * No container can use an account that is signed in on the user's own machine.
     */
    private static function accountFor(AccountProvider $provider, Account $account, Actor $user): Account
    {
        if (! $account->isLocal() && $provider->equals($account->provider)) {
            return $account;
        }

        return Account::query()->offeredTo($provider, [$user->actorId()])
            ->option()
            ->getOrThrow(ChatStartRefused::withoutHeldAccount($provider->label()));
    }

    /**
     * The command that creates the chat, on the driver, model and effort of the profile, or else of the agent that
     * starts it, where none was chosen.
     *
     * @param  AgentContract  $agent
     * @param  Actor  $user
     * @param  StartChatData  $data
     * @param  Option<ProfileContract>  $profile
     * @return CreateChatCommand
     */
    private function createCommandOf(
        AgentContract $agent,
        Actor $user,
        StartChatData $data,
        Option $profile = new None(),
    ): CreateChatCommand {
        $account = Account::query()->findOrFail($agent->accountId);
        $ofAgent = new AgentChoice($account->provider, $agent->model->key(), $agent->effort->key());

        $choice = $profile
            ->map(static fn (ProfileContract $by): AgentChoice => new AgentChoice($by->driver, $by->model, $by->effort))
            ->getOrElse($ofAgent)
            ->with($this->providers, model: self::suppliedText($data->model), effort: self::suppliedText($data->effort));

        $accountId = self::accountFor($choice->driver, $account, $user)->id;
        $chat = CreateChatData::new($data->title, $choice->model, $choice->effort);
        $profileId = $profile->map(static fn (ProfileContract $chosen): string => $chosen->id);

        return new CreateChatCommand($accountId, $chat, self::suppliedText($data->project), $profileId);
    }

    /**
     * The supplied text, if the tool gave a value for it.
     *
     * @param  string|Optional  $value
     * @return Option<string>
     */
    private static function suppliedText(string|Optional $value): Option
    {
        if ($value instanceof Optional) {
            return new None();
        }

        return new Some($value);
    }

    /**
     * The user the agent works for in the chat, in a group the first who may use its account; none in a chat of agents alone, such as that of a subagent.
     *
     * @param  string  $inboxId
     * @param  string  $accountId
     * @return Option<Actor>
     */
    private function userOf(string $inboxId, string $accountId): Option
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        $memberIds = Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);

        $members = array_map($this->actors->actorOf(...), $memberIds);

        $users = array_values(array_filter($members, new UserActorType()->includes(...)));
        $account = Account::query()->findOrFail($accountId);
        $allowed = array_filter($users, static fn (Actor $user): bool => $account->isAllowedFor($user->actorId()));

        return Option::fromArraysValue([...$allowed, ...$users], 0);
    }
}
