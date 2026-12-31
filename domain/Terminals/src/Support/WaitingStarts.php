<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\WebAccessReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Commands\RefuseTerminalStart\RefuseTerminalStartCommand;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Dto\OpenedLocalRun;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Facades\Log;

/**
 * The agents of closed terminals that wait until a program of their own user on their own machine starts them.
 */
final readonly class WaitingStarts
{
    /**
     * The most chats one program is told of at once.
     */
    private const int LIST_LIMIT = 20;

    public function __construct(
        private WantedStarts $wanted,
        private AgentsApi $agents,
        private CurrentActor $current,
        private LocalAgentLauncher $launcher,
        private ChatAgentReader $chatAgents,
        private ProjectsApi $projects,
        private DriverRunStore $runs,
        private WebAccessReader $webAccess,
        private CommandBus $commands,
    ) {}

    /**
     * The chats of the owner in the project that may start on the machine now, each by the run whose session it goes
     * on with.
     *
     * @param  string  $ownerId
     * @param  string  $machineMark
     * @param  string  $projectId
     * @return list<array{chat: string, previousRun: string, version: int}>
     */
    public function of(string $ownerId, string $machineMark, string $projectId): array
    {
        if (! $this->wanted->waitOn($machineMark)) {
            return [];
        }

        if ($this->forgetWhenNoneWaits($machineMark)) {
            return [];
        }

        return TerminalChat::query()
            ->wantingStartOn($machineMark)
            ->forOwner($ownerId)
            ->forProject($projectId)
            ->oldest('start_wanted_since')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->filter(static fn (TerminalChat $chat): bool => $chat->canStartAgain())
            ->map(static fn (TerminalChat $chat): array => [
                'chat' => strtolower($chat->id),
                'previousRun' => strtolower($chat->sessionRunId()),
                'version' => $chat->version,
            ])
            ->values()
            ->all();
    }

    /**
     * Opens the next run of the chat for the program that takes it, which calls with the token of the digest; none when
     * it went on since the program saw it, or is not one of the owner's in that project and on that machine.
     *
     * @param  string  $chatId
     * @param  string  $ownerId
     * @param  string  $machineMark
     * @param  string  $previousRunId
     * @param  int  $version
     * @param  string  $tokenHash
     * @param  string  $projectId
     * @return Option<TerminalAgentStartData>
     */
    public function take(
        string $chatId,
        string $ownerId,
        string $machineMark,
        string $previousRunId,
        int $version,
        string $tokenHash,
        string $projectId,
    ): Option {
        return TerminalChat::query()
            ->whereKey(strtolower($chatId))
            ->wantingStartOn($machineMark)
            ->forOwner($ownerId)
            ->forProject($projectId)
            ->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->version === $version
                && strtolower($chat->sessionRunId()) === strtolower($previousRunId)
                && $chat->canStartAgain())
            ->flatMap(fn (TerminalChat $chat): Option => $this->start($chat, $tokenHash));
    }

    /**
     * Takes the signal of the machine away once no agent waits there, and says whether it did.
     */
    private function forgetWhenNoneWaits(string $machineDigest): bool
    {
        if (TerminalChat::query()->wantingStartOn($machineDigest)->exists()) {
            return false;
        }

        $this->wanted->forget($machineDigest);

        return true;
    }

    /**
     * @param  TerminalChat  $chat
     * @param  string  $tokenHash
     * @return Option<TerminalAgentStartData>
     */
    private function start(TerminalChat $chat, string $tokenHash): Option
    {
        // A run without a terminal takes none of the flags, which may limit what the driver does.
        if ($chat->has_own_flags) {
            return $this->refuse($chat, __('terminals.terminal_texts.launcher.needs_terminal'));
        }

        $previousRunId = $chat->sessionRunId();
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $place = new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version, new Some($tokenHash));

        try {
            $this->current->actingAs(
                $chat->agent_actor_id,
                fn (): mixed => $this->agents->resume($place, $agent->id, $chat->inbox_id),
            );
        } catch (DomainRefusal $refusal) {
            Log::warning("A closed terminal's agent was not started: {$refusal->getMessage()}", [
                'agent' => $chat->agent_actor_id,
            ]);

            return $this->refuse($chat, $refusal->getMessage());
        }

        $this->forgetWhenNoneWaits($chat->machine_mark->get());

        return new Some($this->startData($chat->refresh(), $previousRunId));
    }

    /**
     * Keeps why the chat is not started, and gives no start.
     *
     * @param  TerminalChat  $chat
     * @param  string  $reason
     * @return Option<TerminalAgentStartData>
     */
    private function refuse(TerminalChat $chat, string $reason): Option
    {
        $this->commands->dispatch(new RefuseTerminalStartCommand($chat->id, $reason));

        $this->forgetWhenNoneWaits($chat->machine_mark->get());

        return new None();
    }

    /**
     * What the program starts: what the terminal ran with, never more, and no token, as the program made its own.
     */
    private function startData(TerminalChat $chat, string $previousRunId): TerminalAgentStartData
    {
        $resource = $chat->asResource();
        $provider = $this->chatAgents->providerOf($resource);
        $run = $this->runs->findOrFailById($chat->driver_run_id);
        $opened = new OpenedLocalRun($run);
        $opensWeb = $this->webAccess->allowsWeb($chat->agent_actor_id);

        return $this->launcher->startData($resource, $opened, $provider, new Some($previousRunId))
            ->withExtraFiles($this->projects->findOrFailById($chat->project_id)->alsoSend)
            ->withWebFlag($provider->webFlagWhen($opensWeb));
    }
}
