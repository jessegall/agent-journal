<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use Domain\Chat\Contracts\GivenChoiceSource;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Enums\AgentChangeState;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Agents\TurnDeliveryFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the change of account, model or effort an agent has not run on yet.
 */
#[Scoped]
final readonly class PendingChangeReader
{
    public function __construct(
        private AgentsApi $agents,
        private AgentChangeWriter $words,
        private Journal $journal,
    ) {}

    /**
     * The change that waits in the chat for the agent's next turn; none when the agent goes on as it was, or runs in a
     * terminal, which shows its own.
     *
     * @param  AgentContract  $agent
     * @param  string  $inboxId
     * @return Option<AgentChangeData>
     */
    public function changeOf(AgentContract $agent, string $inboxId): Option
    {
        $choice = UsedChoiceData::ofAgent($agent);

        return $agent->usedChoice
            ->filter($agent->hasChoosableSettings(...))
            ->filterNot($choice->isSameAs(...))
            ->flatMap(fn (UsedChoiceData $used): Option => $this->pendingOf($used, $choice, $agent, $inboxId));
    }

    /**
     * The broadcasts after which the program of the chat's agent may run on another choice.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function reloadEventsOf(string $inboxId): array
    {
        $events = [];

        foreach ($this->givenChoices() as $source) {
            array_push($events, ...$source->reloadEventsOf($inboxId));
        }

        return $events;
    }

    /**
     * Those who know what the program of an agent was given.
     *
     * @return list<GivenChoiceSource>
     */
    private function givenChoices(): array
    {
        return $this->journal->extensions()->implementing(GivenChoiceSource::class)->make();
    }

    /**
     * The change with how far the start of the turn that is to use it came.
     *
     * @param  UsedChoiceData  $used
     * @param  UsedChoiceData  $choice
     * @param  AgentContract  $agent
     * @param  string  $inboxId
     * @return Option<AgentChangeData>
     */
    private function pendingOf(
        UsedChoiceData $used,
        UsedChoiceData $choice,
        AgentContract $agent,
        string $inboxId,
    ): Option {
        $start = $this->startOf($agent, $inboxId);
        $failure = $start->flatMap(static fn (AgentStartResource $start): Option => $start->failure);

        $state = match (true) {
            $failure->isDefined() => AgentChangeState::Failed,
            $start->isDefined() => AgentChangeState::Starting,
            $this->isGiven($agent) => AgentChangeState::Ready,
            default => AgentChangeState::Queued,
        };

        $label = $failure->map(self::failureLabelOf(...))
            ->orElse(self::waitingLabelOf($state, AgentChangeWriter::isOnOtherProgram($used, $choice)));

        $action = $failure->flatMap(
            fn (StartFailureData $failure): Option => $this->actionOf($failure, $agent, $inboxId),
        );

        return $this->words->changeOf($used, $choice, $state)->map(
            static fn (AgentChangeData $change): AgentChangeData => $change->explainedBy($label, $action),
        );
    }

    /**
     * Whether the program of the agent has the choice already, so it runs on it before its next turn.
     */
    private function isGiven(AgentContract $agent): bool
    {
        return array_any(
            $this->givenChoices(),
            static fn (GivenChoiceSource $source): bool => $source->hasChoice($agent),
        );
    }

    /**
     * The start of the agent in the chat that runs or failed.
     *
     * @param  AgentContract  $agent
     * @param  string  $inboxId
     * @return Option<AgentStartResource>
     */
    private function startOf(AgentContract $agent, string $inboxId): Option
    {
        $filters = AgentStartFilters::inInbox($inboxId)
            ->overlappingStatuses(AgentStartStatus::Running, AgentStartStatus::Failed);

        $found = $this->agents->findAgentStarts($filters)->first(
            static fn (AgentStartResource $start): bool => $start->actorId === $agent->actorId
                && ($start->status->is(AgentStartStatus::Running) || $start->failure->isDefined()),
        );

        return Option::fromValue($found);
    }

    /**
     * Why the turn did not start, in two words.
     */
    private static function failureLabelOf(StartFailureData $failure): string
    {
        if ($failure->isSignInNeeded) {
            return __('chat.agent_change.signed_out');
        }

        return __('chat.agent_change.not_started');
    }

    /**
     * The word of a change that waits, or of another program that first reads the chat; none for one its sign says alone.
     *
     * @param  AgentChangeState  $state
     * @param  bool  $isOnOtherProgram
     * @return Option<string>
     */
    private static function waitingLabelOf(AgentChangeState $state, bool $isOnOtherProgram): Option
    {
        if ($state->is(AgentChangeState::Queued)) {
            return new Some(__('chat.agent_change.queued'));
        }

        return Option::when($isOnOtherProgram, static fn (): string => __('chat.agent_change.reading'));
    }

    /**
     * What helps after the failure: signing in, or trying again while the messages still wait.
     *
     * @param  StartFailureData  $failure
     * @param  AgentContract  $agent
     * @param  string  $inboxId
     * @return Option<PageActionData>
     */
    private function actionOf(StartFailureData $failure, AgentContract $agent, string $inboxId): Option
    {
        if ($failure->isSignInNeeded) {
            return new Some(PageActionData::dialog(
                __('chat.agent_change.sign_in'),
                DialogReferenceData::forRecord(AddAccountDialog::class, $agent->accountId),
            ));
        }

        $waiting = $this->agents->findTurnDeliveries(
            TurnDeliveryFilters::newestWaitingIn($inboxId, [$agent->actorId]),
        );

        return Option::fromValue($waiting->first())->map(
            static fn (TurnDeliveryResource $delivery): PageActionData => PageActionData::ofCommand(
                __('core.frontend.words.try_again'),
                ResumeTurnDeliveryCommand::class,
                $delivery->id,
                ['version' => $delivery->version],
            ),
        );
    }
}
