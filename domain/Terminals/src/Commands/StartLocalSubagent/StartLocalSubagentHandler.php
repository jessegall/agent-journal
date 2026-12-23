<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartLocalSubagent;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalSubagentLauncher;
use Generator;
use Illuminate\Support\Str;

#[Handles(StartLocalSubagentCommand::class)]
final readonly class StartLocalSubagentHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private AgentsApi $agents,
        private CommandBus $commands,
        private CurrentActor $current,
        private LocalSubagentLauncher $launcher,
        private ProjectsApi $projects,
    ) {}

    /**
     * Starts the conversation on the user's own login, on the provider's headless driver, and the terminal chat of the
     * subagent with the same answer to permission questions as the terminal it starts in.
     *
     * @param  StartLocalSubagentCommand  $command
     * @return Generator<int, PublishAgentFilesCommand, mixed, StartedConversationData>
     */
    public function handle(StartLocalSubagentCommand $command): Generator
    {
        $options = $command->options;

        $hostChat = TerminalChat::query()->forAgent($command->hostActorId)->connected()->lockForUpdate()->option()
            ->getOrThrow(TerminalChatRefused::notConnected());

        $project = $this->projects->findOrFailById($hostChat->project_id);
        $role = Option::fromValue($options->role);

        $conversation = $this->agents->startConversation(
            $this->localAccountIdOf($hostChat->owner_id, $options->provider),
            label: $options->role,
            driver: $options->provider->relayDriver(),
            model: $options->model,
            effort: $options->effort,
            role: $role,
        );

        $agentActorId = $conversation->agentActorId;
        $isInCopy = $options->isWriter || $hostChat->is_in_copy;

        $start = $this->launcher->openRun(
            $agentActorId,
            $conversation->inbox->id,
            $project,
            $options->provider,
            $isInCopy,
        );

        $chat = TerminalChat::create(
            $this->actors->actorOf($hostChat->owner_id),
            $project,
            $this->actors->actorOf($agentActorId),
            $conversation->inbox,
            $start->run,
            CreateTerminalChatData::new(
                strtolower((string) Str::ulid()),
                skipsPermissions: $hostChat->skips_permissions,
                parentActorId: $command->hostActorId,
                copyBranch: $options->isWriter ? LocalSubagentLauncher::branchFor($options->role, $agentActorId) : null,
                isInCopy: $isInCopy,
            ),
        );

        $this->launcher->launch($chat, $start, $options->provider, new None());

        yield new PublishAgentFilesCommand([$agentActorId]);

        return $conversation;
    }

    /**
     * The user's account of the driver's login on this machine, made when they have none yet.
     */
    private function localAccountIdOf(string $ownerId, AccountProvider $provider): string
    {
        foreach (Account::query()->localOf($ownerId, $provider)->option() as $account) {
            return $account->id;
        }

        $accountId = (string) Str::ulid();

        $this->current->actingAs($ownerId, fn (): mixed => $this->commands->dispatch(
            new CreateLocalAccountCommand($accountId, CreateLocalAccountData::new($provider)),
        ));

        return $accountId;
    }
}
