<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Terminals\Dto\AtApprovedTerminal;
use Domain\Terminals\Dto\InTerminal;
use Domain\Terminals\Exceptions\TerminalAccountRefused;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Exceptions\UnsupportedStart;
use Domain\Terminals\Jobs\AddAgentToChosenProfile;
use Domain\Terminals\Jobs\ResumeAgents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalRunStarter;
use Generator;
use Override;

/**
 * Starts agents in a terminal on the user's machine: a new one, or the one of a chat its owner lets a terminal take up.
 */
final readonly class TerminalStartDriver implements AgentStartDriver
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private TerminalRunStarter $runs,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(AgentPlace $place): bool
    {
        return $place instanceof InTerminal || $place instanceof AtApprovedTerminal;
    }

    /**
     * {@inheritDoc}
     *
     * The user chose the account in the terminal, so there is none to choose.
     */
    #[Override]
    public function accountsOn(AgentStartRequest $request, AccountProvider $provider): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AgentStartRequest $request): PreparedAgentStart
    {
        $place = $request->place;
        $data = $request->data;

        if ($place instanceof InTerminal && $data instanceof NewAgentData) {
            return $this->prepareNew($place, $data);
        }

        if ($place instanceof AtApprovedTerminal && $data instanceof ResumeAgentData) {
            return $this->prepareReturn($request, $place, $data);
        }

        throw UnsupportedStart::atTerminal();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        if ($subject->opened->isDefined()) {
            return yield from $this->startNew($plan, $subject);
        }

        return yield from $this->goOn($plan, $subject);
    }

    /**
     * The provider's own program for a terminal, on the account chosen there.
     */
    private function prepareNew(InTerminal $place, NewAgentData $data): PreparedAgentStart
    {
        $provider = $this->providers->of($data->provider);
        $accountId = $data->accountId->getOrThrow(TerminalAccountRefused::notUsable());

        return new PreparedAgentStart($provider->terminalDriver(), $accountId, new Some($place));
    }

    /**
     * The program and the account the agent has; refused when the chat is not that of the agent, or of another owner,
     * inbox or project.
     */
    private function prepareReturn(
        AgentStartRequest $request,
        AtApprovedTerminal $place,
        ResumeAgentData $data,
    ): PreparedAgentStart {
        $agent = $request->existing->get();

        $isSameChat = TerminalChat::query()
            ->whereKey($place->chatId)
            ->forOwner($request->actor->actorId())
            ->forAgent($agent->actorId)
            ->inInbox($data->inboxId)
            ->forProject($place->project->id)
            ->exists();

        if (! $isSameChat) {
            throw TerminalChatRefused::changed();
        }

        return new PreparedAgentStart($agent->driver, $agent->accountId, new Some($place));
    }

    /**
     * Opens the run of a new agent and the terminal chat that holds both.
     *
     * @param  PreparedAgentStart  $plan
     * @param  StartedAgent  $subject
     * @return Generator<int, AddAgentToChosenProfile|PublishAgentFilesCommand, mixed, StartedAgent>
     */
    private function startNew(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        $place = $plan->detailsFor(InTerminal::class);
        $inbox = $subject->conversation()->inbox;
        $agent = $subject->agent;

        $run = $this->runs->start(
            $agent->actorId,
            $inbox->id,
            $place->tokenHash,
            $plan->driver,
            $place->project,
            $place->chat->isInCopy,
            $place->executionHost,
            $place->linkedFolder,
        );

        TerminalChat::create(
            $this->current->actor(),
            $place->project,
            $agent,
            $inbox,
            $run,
            $place->chat,
            new Some($place->registration),
            $place->machineMark,
            $place->machineName,
            $place->linkedFolder,
        );

        yield new AddAgentToChosenProfile($agent->actorId, $place->chat->tabChoices);
        yield new PublishAgentFilesCommand([$agent->actorId]);

        return $subject->withRun($run->id);
    }

    /**
     * Opens the next run of the agent and binds its chat to it. The agent gets its instructions as they are now, as an
     * update of the journal may have changed them, and the agents it started go on.
     *
     * @param  PreparedAgentStart  $plan
     * @param  StartedAgent  $subject
     * @return Generator<int, PublishAgentFilesCommand|ResumeAgents, mixed, StartedAgent>
     */
    private function goOn(PreparedAgentStart $plan, StartedAgent $subject): Generator
    {
        $place = $plan->detailsFor(AtApprovedTerminal::class);
        $chat = TerminalChat::query()->findOrFail($place->chatId);

        $run = $this->runs->start(
            $chat->agent_actor_id,
            $chat->inbox_id,
            $place->tokenHash,
            $plan->driver,
            $place->project,
            $chat->is_in_copy,
        );

        $chat->reconnect(
            $run,
            $place->proof,
            $place->registration,
            $place->machineMark,
            $place->linkedFolder,
        );

        yield new PublishAgentFilesCommand([$chat->agent_actor_id]);
        yield new ResumeAgents($chat->agent_actor_id);

        return $subject->withRun($run->id);
    }
}
