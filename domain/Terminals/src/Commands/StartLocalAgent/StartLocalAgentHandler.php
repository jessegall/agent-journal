<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartLocalAgent;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\LocalAgentLauncher;
use Generator;
use Illuminate\Support\Str;

#[Handles(StartLocalAgentCommand::class)]
final readonly class StartLocalAgentHandler extends CommandHandler
{
    public function __construct(
        private LocalAgentAccountChooser $accounts,
        private ActorResolver $actors,
        private AgentsApi $agents,
        private LocalAgentLauncher $launcher,
        private ProjectsApi $projects,
    ) {}

    /**
     * Starts the conversation on an account that works on the user's machine, on the provider's headless driver, and
     * the terminal chat of the child agent with the same answer to permission questions as the terminal it starts in.
     *
     * @param  StartLocalAgentCommand  $command
     * @return Generator<int, PublishAgentFilesCommand, mixed, StartedConversationData>
     */
    public function handle(StartLocalAgentCommand $command): Generator
    {
        $hostChat = TerminalChat::query()->forAgent($command->hostActorId)->connected()->lockForUpdate()->option()
            ->getOrThrow(TerminalChatRefused::notConnected());

        $conversation = $this->startConversation($hostChat, $command->options);

        $this->startRun($command, $hostChat, $conversation);

        yield new PublishAgentFilesCommand([$conversation->agentActorId]);

        return $conversation;
    }

    /**
     * Opens the child agent's run in a terminal chat of its own, and has the terminal of its parent start it.
     */
    private function startRun(
        StartLocalAgentCommand $command,
        TerminalChat $hostChat,
        StartedConversationData $conversation,
    ): void {
        $options = $command->options;
        $project = $this->projects->findOrFailById($hostChat->project_id);
        $isInCopy = $options->isWriter || $hostChat->is_in_copy;
        $sessionId = strtolower((string) Str::ulid());
        $copyBranch = $this->copyBranchFor($options, $conversation->agentActorId)->getOrElse(null);
        $executionHost = $hostChat->getDriverRun()->execution_host;

        $start = $this->launcher->openRun(
            $conversation->agentActorId,
            $conversation->inbox->id,
            $project,
            $options->provider,
            $isInCopy,
            $executionHost,
        );

        $data = CreateTerminalChatData::new(
            $sessionId,
            skipsPermissions: $hostChat->skips_permissions,
            parentActorId: $command->hostActorId,
            copyBranch: $copyBranch,
            isInCopy: $isInCopy,
        );

        $chat = $this->createChat($hostChat, $project, $conversation, $start->run, $data);

        $this->launcher->launch($chat, $start, $options->provider);
    }

    /**
     * Starts the child agent's conversation for the owner of the parent's chat.
     */
    private function startConversation(TerminalChat $hostChat, AgentStartOptions $options): StartedConversationData
    {
        return $this->agents->startConversation(
            $this->accounts->idFor($hostChat->owner_id, $options->provider),
            label: $options->role,
            driver: $options->provider->relayDriver(),
            model: $options->model,
            effort: $options->effort,
            role: Option::fromValue($options->role),
        );
    }

    /**
     * The branch for a writer's own copy of the project; none for a reader.
     *
     * @param  AgentStartOptions  $options
     * @param  string  $agentActorId
     * @return Option<string>
     */
    private function copyBranchFor(AgentStartOptions $options, string $agentActorId): Option
    {
        return Option::when(
            $options->isWriter,
            static fn (): string => LocalAgentLauncher::branchFor($options->role, $agentActorId),
        );
    }

    /**
     * Creates the terminal chat the child agent's run works in, for the owner of the parent's.
     */
    private function createChat(
        TerminalChat $hostChat,
        ProjectContract $project,
        StartedConversationData $conversation,
        DriverRun $run,
        CreateTerminalChatData $data,
    ): TerminalChat {
        return TerminalChat::create(
            $this->actors->actorOf($hostChat->owner_id),
            $project,
            $this->actors->actorOf($conversation->agentActorId),
            $conversation->inbox,
            $run,
            $data,
        );
    }
}
