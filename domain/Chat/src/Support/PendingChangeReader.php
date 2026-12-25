<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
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

/**
 * Reads the change of account, model or effort an agent has not run on yet.
 */
final readonly class PendingChangeReader
{
    public function __construct(private AgentsApi $agents, private AgentChangeWriter $words) {}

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
        return $failure->isSignInNeeded ? __('chat.agent_change.signed_out') : __('chat.agent_change.not_started');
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
