<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\States;

use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Agents\Dtos\AgentText;
use App\Agents\Enums\StopPreparationStatus;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\Bus\Command;
use App\Deprecated\Processes\Contracts\StopPlanner;
use App\Deprecated\Processes\Dtos\StopPreparation;
use App\Deprecated\Processes\Dtos\StopPreparationRequest;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\CertifyStopVerification\CertifyStopVerificationCommand;
use App\Deprecated\Sessions\Commands\OpenStopVerification\OpenStopVerificationCommand;
use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Contracts\SessionRevisionRevoked;
use App\Deprecated\Sessions\Dtos\StartPolicy;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\Sessions\Events\StopHoldReleased;
use App\Deprecated\Sessions\Models\StopVerification;
use App\Deprecated\Sessions\States\Data\UnchangedFailureRun;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\ScriptMomentRunner;
use App\Deprecated\States\Contracts\Work\BaseState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Dtos\WorkReference;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\ScriptState;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StartPayloads\StopHoldStart;
use App\Deprecated\States\StopHoldState;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The bottom of every stack, the session's frozen profile: it grants tool calls and file changes by the profile's
 * access, runs the stop script and final stop conditions at a stop, and refuses every tool once the revision is retired.
 *
 * @deprecated
 */
#[StateType('core.profile', schemaVersion: 1)]
final class ProfileState extends AgentState implements BaseState, SubjectState, UniqueState
{
    /**
     * How many failed stops in a row, with the same failures and no change between them, hold the work.
     */
    public const int UNCHANGED_FAILURE_LIMIT = 3;

    /**
     * The work of a session no one started for other work: its own.
     */
    private const string OWNED_WORK = 'own-work';

    private UnchangedFailureRun $unchangedFailures;

    private bool $isRevoked = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    public function __construct(
        SessionStart $start,
        private readonly StopPlanner $stopPlanner,
        private readonly ScriptMomentRunner $scripts,
    ) {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->unchangedFailures = UnchangedFailureRun::from([]);
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->sessionId;
    }

    /**
     * @return Generator<int, AgentState>
     */
    public function initialChildren(): Generator
    {
        if ($this->scripts->hasMomentHandler($this->sessionId)) {
            yield new ScriptState(
                new SessionStart(new StackTarget($this->agentId, $this->sessionId)),
                $this->scripts,
            );
        }
    }

    // ----------[ Hooks ]----------

    public function onToolRequested(ToolRequested $input): StateReplyDecision
    {
        return $this->decide([$input->operation]);
    }

    public function onFileEditRequested(FileEditRequested $input): StateReplyDecision
    {
        return $this->decide($input->changes->operations());
    }

    /**
     * A delegate lets the agent stop, a message line lets it stop with that line, a deny refuses the stop; the stop's
     * attempt is opened, held or certified by the commands it answers with.
     *
     * @return Generator<int, StateReplyDecision|MessageLine|StopHoldState|Command<mixed>|Event>
     */
    public function onStopRequested(StopRequested $input): Generator
    {
        $frozen = $this->frozenPolicy();

        if ($frozen->isEmpty()) {
            return;
        }

        $policy = $frozen->get();

        $preparation = yield from $this->prepare($input->hook, $policy);

        if ($preparation->status === StopPreparationStatus::FinalVerifications) {
            foreach ($this->finalVerifications($input->hook, $policy) as $reply) {
                yield $reply;
            }

            return;
        }

        yield $this->stopReply($preparation);
    }

    // ----------[ Events ]----------

    /**
     * The revision this session started from was retired: from now on it uses no more tools.
     */
    public function onSessionRevisionRevoked(SessionRevisionRevoked $event): void
    {
        $frozen = $this->frozenPolicy();

        if ($frozen->isEmpty()) {
            return;
        }

        $policy = $frozen->get();

        $key = $event->key;

        if ($this->matchesFrozenRevision($policy, $key, $event->revision)) {
            $this->isRevoked = true;
        }
    }

    /**
     * The owner released the hold of this session: its failures are counted afresh.
     */
    public function onStopHoldReleased(StopHoldReleased $event): void
    {
        if ($this->isCurrentSession($event->sessionId)) {
            $this->unchangedFailures->passStop();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Passes the call when the frozen profile grants every operation of it, refuses it with the first refusal's reason
     * otherwise, and refuses everything once the revision was retired; a session with no profile frozen passes.
     *
     * @param  list<AccessOperationDeclaration>  $operations
     */
    private function decide(array $operations): StateReplyDecision
    {
        if ($this->isRevoked === true) {
            return StateReplyDecision::deny(AgentText::of('core.access.revoked'));
        }

        $frozen = $this->frozenPolicy();

        if ($frozen->isEmpty()) {
            return StateReplyDecision::delegate();
        }

        $access = $frozen->get()->access;

        foreach ($operations as $operation) {
            $decision = $access->decide($operation);

            if ($decision->isAllowed === false) {
                return StateReplyDecision::deny(AgentText::of('core.access.refused', ['reason' => $decision->reason]));
            }
        }

        return StateReplyDecision::delegate();
    }

    /**
     * Prepares the stop by the session's profile revision: its command runs inside the hook, and how it came out is
     * read from what the command answered; a stop that needs no preparation goes straight to its final checks.
     *
     * @return Generator<int, Command<mixed>, mixed, StopPreparation>
     */
    private function prepare(HookIdentity $stop, StartPolicy $policy): Generator
    {
        $request = $this->stopRequestOf($stop, $policy);
        $command = $request->flatMap($this->stopPlanner->preparationCommand(...));

        if ($command->isEmpty()) {
            return $this->stopPlanner->preparationOf(None::create());
        }

        $prepared = yield $command->get();

        return $this->stopPlanner->preparationOf($prepared);
    }

    /**
     * What preparing the stop by the session's profile revision asks; none for a session started without a profile,
     * whose stop needs no preparation.
     *
     * @return Option<StopPreparationRequest>
     */
    private function stopRequestOf(HookIdentity $stop, StartPolicy $policy): Option
    {
        if ($policy->hasNoFrozenRevision()) {
            return None::create();
        }

        $work = WorkReference::free(self::OWNED_WORK);
        $actor = new StackTarget($this->agentId, $this->sessionId)->actorReference();

        return Some::create(new StopPreparationRequest(
            $actor,
            $work,
            $policy->profileKey,
            $policy->startRevision,
            $policy->access,
            $stop->hookId,
        ));
    }

    /**
     * The answers of the stop's final checks: its attempt is opened on its first call, and a retried stop reads what
     * the checks found.
     *
     * @return list<StateReplyDecision|MessageLine|StopHoldState|Command<mixed>|Event>
     */
    private function finalVerifications(HookIdentity $stop, StartPolicy $policy): array
    {
        $open = new OpenStopVerificationCommand($this->sessionId, $stop->hookId);

        if ($policy->stopConditions->isEmpty()) {
            return [$open];
        }

        $session = AgentSessionResolver::one($stop->sessionId)->resolve();

        return $session->stopVerificationOf($stop->hookId)
            ->map(fn (StopVerification $attempt) => $this->checkedReplies($attempt, $stop))
            ->getOrElse([$open, new MessageLine('core.stop.checks_running')]);
    }

    /**
     * The answers to what the checks of the stop's opened attempt found so far.
     *
     * @return list<StateReplyDecision|MessageLine|StopHoldState|Command<mixed>|Event>
     */
    private function checkedReplies(StopVerification $attempt, HookIdentity $stop): array
    {
        $stopOutcome = $attempt->result;

        return match ($stopOutcome->status) {
            StopVerificationStatus::Pending => [
                new MessageLine('core.stop.checks_running'),
            ],
            StopVerificationStatus::Passed => [
                $this->passed(),
                new CertifyStopVerificationCommand($this->sessionId, $stop->hookId),
            ],
            StopVerificationStatus::Failed => $this->refuseOrHold($attempt, $stopOutcome->failureSummary()),
            StopVerificationStatus::Unresolved => [
                StateReplyDecision::deny('core.stop.checks_unresolved'),
            ],
        };
    }

    /**
     * A passed stop starts the count of unchanged failures again.
     */
    private function passed(): StateReplyDecision
    {
        $this->unchangedFailures->passStop();

        return StateReplyDecision::delegate();
    }

    /**
     * Refuses a failed stop, or holds the work once this failure is the last of a run of unchanged failures.
     *
     * @return list<StateReplyDecision|MessageLine|StopHoldState|Command<mixed>>
     */
    private function refuseOrHold(StopVerification $attempt, string $failureSummary): array
    {
        $failure = $attempt->outcomeOf($failureSummary);

        $this->unchangedFailures->failAttempt($attempt->id, $failure);

        if ($this->unchangedFailures->count < self::UNCHANGED_FAILURE_LIMIT) {
            return [
                StateReplyDecision::deny(AgentText::of('core.stop.refused', ['conditions' => $failureSummary])),
            ];
        }

        return [
            new MessageLine(AgentText::of('core.stop.held', ['conditions' => $failureSummary])),
            new StopHoldState(new StopHoldStart(new StackTarget($this->agentId, $this->sessionId), $attempt->id)),
        ];
    }

    /**
     * @return Option<StartPolicy>
     */
    private function frozenPolicy(): Option
    {
        return AgentSessionResolver::one($this->sessionId)->resolve()->frozen_policy;
    }

    private function stopReply(StopPreparation $preparation): MessageLine|StateReplyDecision
    {
        if ($preparation->status === StopPreparationStatus::ReturnToActor) {
            return StateReplyDecision::deny($preparation->message);
        }

        return new MessageLine($preparation->message);
    }

    private function isCurrentSession(string $sessionId): bool
    {
        return $sessionId === $this->sessionId;
    }

    private function matchesFrozenRevision(StartPolicy $policy, StartProfileKey $key, int $revision): bool
    {
        return $policy->profileKey?->equals($key) === true && $policy->startRevision === $revision;
    }
}
