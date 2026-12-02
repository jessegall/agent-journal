<?php

declare(strict_types=1);

namespace App\Sessions\States;

use App\Agents\Enums\StopPreparationStatus;
use App\Contracts\Events\Event;
use App\Events\Accounts\ProfileRevisionRevoked;
use App\Events\Sessions\StopHoldReleased;
use App\Models\Sessions\StopCheck;
use App\Processes\Contracts\StopEvidence;
use App\Processes\Contracts\StopPreparer;
use App\Processes\Values\StopPreparation;
use App\Processes\Values\StopPreparationRequest;
use App\Sessions\Commands\CertifyStopCheck\CertifyStopCheckCommand;
use App\Sessions\Commands\HoldStop\HoldStopCommand;
use App\Sessions\Commands\OpenStopCheck\OpenStopCheckCommand;
use App\Sessions\Contracts\SessionFact;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\States\Values\UnchangedFailures;
use App\Sessions\Values\StartPolicy;
use App\Sessions\Values\StopIdentity;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\MessageLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use App\Support\Command;
use App\Support\Decisions\Decision;
use App\Support\Inputs\FileEditRequested;
use App\Support\Inputs\StopRequested;
use App\Support\Inputs\ToolRequested;
use App\Support\Inputs\Values\HookIdentity;
use App\Values\AgentText;
use App\Values\Operation;
use App\Values\StackTarget;
use App\Values\WorkReference;
use Generator;

/**
 * The bottom of every stack, the session's frozen profile: it grants tool calls and file changes by the profile's
 * access, runs the stop script and final stop conditions at a stop, and refuses every tool once the revision is retired.
 */
#[StateType('core.profile', schemaVersion: 1)]
final class ProfileState extends AgentState implements BaseState, UniqueState
{
    /**
     * How many failed stops in a row, with the same failures and no change between them, hold the work.
     */
    public const int UNCHANGED_FAILURE_LIMIT = 3;

    /**
     * The work of a session no one started for other work: its own.
     */
    private const string OWN_WORK = 'own-work';

    private UnchangedFailures $unchangedFailures;

    private bool $isRevoked = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    public function __construct(
        SessionStart $start,
        private readonly SessionPolicyReader $policies,
        private readonly StopEvidence $evidence,
        private readonly StopPreparer $preparer,
    ) {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->unchangedFailures = UnchangedFailures::from([]);
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->sessionId;
    }

    // ----------[ Hooks ]----------

    public function onToolRequested(ToolRequested $input): Decision
    {
        return $this->decide([$input->operation]);
    }

    public function onFileEdit(FileEditRequested $input): Decision
    {
        return $this->decide($input->changes->operations());
    }

    /**
     * A delegate lets the agent stop, a message line lets it stop with that line, a deny refuses the stop; the stop's
     * attempt is opened, held or certified by the commands it answers with.
     *
     * @return Generator<int, Decision|MessageLine|Command<mixed>|Event>
     */
    public function onStop(StopRequested $input): Generator
    {
        if (! $this->policies->isFrozenFor($this->sessionId)) {
            return;
        }

        $policy = $this->policies->policyFor($this->sessionId);
        $preparation = $this->prepare($input->hook, $policy);

        if ($preparation->status === StopPreparationStatus::Preparing) {
            yield new MessageLine($preparation->message);
        }

        if ($preparation->status === StopPreparationStatus::ReturnToActor) {
            yield Decision::deny($preparation->message);
        }

        if ($preparation->status === StopPreparationStatus::Held) {
            yield new MessageLine($preparation->message);
        }

        if ($preparation->status === StopPreparationStatus::FinalChecks) {
            foreach ($this->finalChecks($input->hook, $policy) as $answer) {
                yield $answer;
            }
        }
    }

    // ----------[ Events ]----------

    /**
     * The revision this session started from was retired: from now on it uses no more tools.
     */
    public function onProfileRevisionRevoked(ProfileRevisionRevoked $event): void
    {
        if (! $this->policies->isFrozenFor($this->sessionId)) {
            return;
        }

        $policy = $this->policies->policyFor($this->sessionId);

        if ($policy->profileKey === $event->key->key && $policy->profileRevision === $event->revision) {
            $this->isRevoked = true;
        }
    }

    /**
     * The owner released the hold of this session: its failures are counted afresh.
     */
    public function onStopHoldReleased(StopHoldReleased $event): void
    {
        if ($event->sessionId === $this->sessionId) {
            $this->unchangedFailures->passStop();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Passes the call when the frozen profile grants every operation of it, refuses it with the first refusal's reason
     * otherwise, and refuses everything once the revision was retired; a session with no profile frozen passes.
     *
     * @param  list<Operation>  $operations
     */
    private function decide(array $operations): Decision
    {
        if ($this->isRevoked) {
            return Decision::deny(AgentText::of('core.access.revoked'));
        }

        if (! $this->policies->isFrozenFor($this->sessionId)) {
            return Decision::delegate();
        }

        $access = $this->policies->policyFor($this->sessionId)->access;

        foreach ($operations as $operation) {
            $decision = $access->decide($operation);

            if (! $decision->isAllowed) {
                return Decision::deny(AgentText::of('core.access.refused', ['reason' => $decision->reason]));
            }
        }

        return Decision::delegate();
    }

    /**
     * Prepares the stop by the session's profile revision; a session started without a profile needs none.
     */
    private function prepare(HookIdentity $stop, StartPolicy $policy): StopPreparation
    {
        if ($policy->profileKey === null || $policy->profileRevision === null) {
            return StopPreparation::finalChecks();
        }

        $work = WorkReference::free(self::OWN_WORK);

        return $this->preparer->prepare(new StopPreparationRequest(
            new StackTarget($this->agentId, $this->sessionId)->actorReference(),
            $work,
            $policy->profileKey,
            $policy->profileRevision,
            $policy->access,
            $stop->hookId,
        ));
    }

    /**
     * The answers of the stop's final checks: its attempt is opened on its first call, and a retried stop reads what
     * the checks found.
     *
     * @return list<Decision|MessageLine|Command<mixed>|Event>
     */
    private function finalChecks(HookIdentity $stop, StartPolicy $policy): array
    {
        $open = new OpenStopCheckCommand($this->agentId, $this->sessionId, $stop->hookId);

        if ($policy->stopConditions->isEmpty()) {
            return [$open];
        }

        return StopCheck::findOpenedFor(StopIdentity::ofHook($stop))
            ->map(fn (StopCheck $attempt) => $this->checkedAnswers($attempt, $stop))
            ->getOrElse([$open, new MessageLine(AgentText::of('core.stop.checks_running'))]);
    }

    /**
     * The answers to what the checks of the stop's opened attempt found so far.
     *
     * @return list<Decision|MessageLine|Command<mixed>|Event>
     */
    private function checkedAnswers(StopCheck $attempt, HookIdentity $stop): array
    {
        $stopOutcome = $this->evidence->result($attempt->reference);

        return match ($stopOutcome->status) {
            StopCheckStatus::Pending => [
                new MessageLine(AgentText::of('core.stop.checks_running')),
            ],
            StopCheckStatus::Passed => [
                $this->passed(),
                new CertifyStopCheckCommand($this->agentId, $this->sessionId, $stop->hookId),
            ],
            StopCheckStatus::Failed => $this->refuseOrHold($attempt, $stopOutcome->failureSummary()),
            StopCheckStatus::Unresolved => [
                Decision::deny('core.stop.checks_unresolved'),
            ],
        };
    }

    /**
     * A passed stop starts the count of unchanged failures again.
     */
    private function passed(): Decision
    {
        $this->unchangedFailures->passStop();

        return Decision::delegate();
    }

    /**
     * Refuses a failed stop, or holds the work once this failure is the last of a run of unchanged failures.
     *
     * @return list<Decision|MessageLine|Command<mixed>>
     */
    private function refuseOrHold(StopCheck $attempt, string $failureSummary): array
    {
        $failure = $attempt->outcomeOf($failureSummary);

        $this->unchangedFailures->failAttempt($attempt->id, $failure);

        if ($this->unchangedFailures->count < self::UNCHANGED_FAILURE_LIMIT) {
            return [
                Decision::deny(AgentText::of('core.stop.refused', ['conditions' => $failureSummary])),
            ];
        }

        return [
            new MessageLine(AgentText::of('core.stop.held', ['conditions' => $failureSummary])),
            new HoldStopCommand($this->agentId, $this->sessionId, $attempt->id),
        ];
    }
}
