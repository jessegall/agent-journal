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
use App\Engine\Drivers\Accounts\Models\Account;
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
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Generator;
use Spatie\LaravelData\Optional;

#[Handles(StartChatCommand::class)]
final readonly class StartChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private CurrentActor $current,
        private CommandBus $commands,
        private CurrentRun $run,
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
        $create = $this->createCommandOf($agent, self::accountFor($agent, $user), $data);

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
     * The account the new agent runs on: that of the agent that starts the chat, or for one signed in on the user's own
     * machine, which no container can use, the newest of the same provider that the journal holds for the user.
     */
    private static function accountFor(AgentContract $agent, Actor $user): Account
    {
        $account = Account::query()->findOrFail($agent->accountId);

        if (! $account->isLocal()) {
            return $account;
        }

        return Account::query()->heldFor($account->provider)
            ->allowedFor($user->actorId())
            ->newestFirst()
            ->option()
            ->getOrThrow(ChatStartRefused::withoutHeldAccount($account->provider->label()));
    }

    /**
     * The command that creates the chat, with the agent's own model and effort where none was chosen.
     *
     * @param  AgentContract  $agent
     * @param  Account  $account
     * @param  StartChatData  $data
     * @return CreateChatCommand
     */
    private function createCommandOf(AgentContract $agent, Account $account, StartChatData $data): CreateChatCommand
    {
        $model = is_string($data->model) ? $data->model : $agent->model->key();
        $effort = is_string($data->effort) ? $data->effort : $agent->effort->key();
        $chat = CreateChatData::new($data->title, $model, $effort);

        return new CreateChatCommand($account->id, $chat, self::suppliedText($data->project));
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
