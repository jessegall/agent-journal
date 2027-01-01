<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\WebAccessReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Commands\HoldBackTerminalStart\HoldBackTerminalStartCommand;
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
        private StartLevelLog $levels,
    ) {}

    /**
     * The chats of the owner in the project that may start on the machine now, each by the run whose session it goes
     * on with. A chat the program's Journal CLI is too old for is left out and held back.
     *
     * @param  string  $ownerId
     * @param  string  $machineMark
     * @param  string  $projectId
     * @param  int  $startLevel  the start level of the program's Journal CLI
     * @param  Option<string>  $folder  the linked folder of the program that asks
     * @return list<array{chat: string, previousRun: string, version: int}>
     */
    public function of(
        string $ownerId,
        string $machineMark,
        string $projectId,
        int $startLevel,
        Option $folder = new None(),
    ): array {
        $this->levels->note($machineMark, $startLevel);

        if (! $this->wanted->waitOn($machineMark)) {
            return [];
        }

        if ($this->forgetWhenNoneWaits($machineMark)) {
            return [];
        }

        [$startable, $heldBack] = TerminalChat::query()
            ->wantingStartOn($machineMark)
            ->forOwner($ownerId)
            ->forProject($projectId)
            ->oldest('start_wanted_since')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->filter(static fn (TerminalChat $chat): bool => $chat->canStartAgain() && $chat->mayStartIn($folder))
            ->partition(static fn (TerminalChat $chat): bool => $chat->neededStartLevel() <= $startLevel);

        $heldBack->each($this->holdBack(...));

        return $startable
            ->map(static fn (TerminalChat $chat): array => [
                'chat' => strtolower($chat->id),
                'previousRun' => self::previousRunOf($chat),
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
     * @param  Option<string>  $folder  the linked folder of the program that asks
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
        Option $folder = new None(),
    ): Option {
        return TerminalChat::query()
            ->whereKey(strtolower($chatId))
            ->wantingStartOn($machineMark)
            ->forOwner($ownerId)
            ->forProject($projectId)
            ->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->version === $version
                && self::previousRunOf($chat) === strtolower($previousRunId)
                && $chat->canStartAgain()
                && $chat->mayStartIn($folder))
            ->flatMap(fn (TerminalChat $chat): Option => $this->start($chat, $tokenHash));
    }

    /**
     * Has the chat say that its start is held back, unless it did a moment ago.
     */
    private function holdBack(TerminalChat $chat): void
    {
        if ($this->levels->isNewlyHeldBack($chat->id)) {
            $this->commands->dispatch(new HoldBackTerminalStartCommand($chat->id));
        }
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

        // Asked before the start binds the chat to its new run.
        $previousRunId = Option::when(! $chat->awaits_first_start, $chat->sessionRunId());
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
     * The run whose session a start goes on with, as a program names it; a dash for an agent that never had one.
     */
    private static function previousRunOf(TerminalChat $chat): string
    {
        if ($chat->awaits_first_start) {
            return '-';
        }

        return strtolower($chat->sessionRunId());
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

        $this->failFirstStart($chat, $reason);

        $this->forgetWhenNoneWaits($chat->machine_mark->get());

        return new None();
    }

    /**
     * Marks the first start of the chat's agent as failed with the reason; nothing for a chat that ran before, or that
     * another program took meanwhile.
     */
    private function failFirstStart(TerminalChat $chat, string $reason): void
    {
        if (! TerminalChat::query()->findOrFail($chat->id)->awaits_first_start) {
            return;
        }

        $this->agents->reportFailedStart(
            $chat->agent_actor_id,
            $chat->inbox_id,
            $reason,
            new Some(StartStep::StartDriver),
        );
    }

    /**
     * What the program starts: what the terminal ran with, never more, and no token, as the program made its own.
     *
     * @param  TerminalChat  $chat
     * @param  Option<string>  $previousRunId  the run whose session it goes on with
     * @return TerminalAgentStartData
     */
    private function startData(TerminalChat $chat, Option $previousRunId = new None()): TerminalAgentStartData
    {
        $resource = $chat->asResource();
        $provider = $this->chatAgents->providerOf($resource);
        $run = $this->runs->findOrFailById($chat->driver_run_id);
        $opened = new OpenedLocalRun($run);
        $opensWeb = $this->webAccess->allowsWeb($chat->agent_actor_id);

        return $this->launcher->startData($resource, $opened, $provider, $previousRunId)
            ->withExtraFiles($this->projects->findOrFailById($chat->project_id)->alsoSend)
            ->withWebFlag($provider->webFlagWhen($opensWeb));
    }
}
