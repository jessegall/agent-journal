<?php

declare(strict_types=1);

namespace App\Terminals;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Enums\AccessType;
use App\Messages\Data\PrivateInputMessageData;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\TerminalGrant;
use App\Models\Drivers\TerminalView;
use App\Models\Projects\Host;
use App\Policies\AgentTerminalControlPolicy;
use App\Support\ActorReference;
use App\Terminals\Data\TerminalControlData;
use App\Terminals\Enums\TerminalDraftChoice;
use App\Terminals\Enums\TerminalInputType;
use App\Terminals\Enums\TerminalReceiptOutcome;
use App\Terminals\Exceptions\TerminalControlRefused;
use App\Terminals\Exceptions\TerminalViewRefused;
use App\Terminals\Values\PrivateSubmission;
use App\Values\DriverRequestPayload;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * A browser writer's control of an agent's terminal: takes, renewals, releases and every input, each one a host
 * request the host carries out through its input gate. Control is the owner's alone and is checked again on every
 * renewal and input; a grant whose access, session or lifetime ended is retired and revoked at the host.
 */
final readonly class TerminalControls
{
    public function __construct(
        private CurrentAuthorizer $authorizer,
        private CurrentRuntimes $runtimes,
        private DriverRequestLedger $requests,
    ) {}

    /**
     * Takes the runtime's input for the writer through their live read interest. Two takes racing for one runtime
     * leave one holder; a retried take gives its first answer.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function take(
        string $agentId,
        ActorReference $writer,
        string $readInterestId,
        string $takeId,
        CarbonImmutable $now,
    ): string {
        $this->assertCanControl();
        $runtime = $this->lockedRuntime($agentId);
        $taken = TerminalGrant::query()->ownedBy($writer)->ofTake($takeId)->first();

        if ($taken !== null) {
            return $taken->id;
        }

        $interest = TerminalView::query()->ownedBy($writer)->live()->withReadInterest($readInterestId)
            ->ofAgentRuntime($runtime->id)->first();

        if ($interest === null || $interest->hasEndedAt($now)) {
            throw TerminalViewRefused::unknownInterest();
        }

        $host = Host::query()->whereKey($runtime->host_id)->sole();

        if (! $host->canCarryOutBrowserInput()) {
            throw TerminalControlRefused::watchOnly();
        }

        if (TerminalGrant::query()->acrossActors()->holdingRuntime($runtime->id, $now)->exists()) {
            throw TerminalControlRefused::controlHeld();
        }

        $grant = TerminalGrant::create($writer, $runtime->load('session'), $interest, $takeId, $now);

        $request = $this->send($runtime, DriverOperation::TakeControl, "take:{$takeId}", [
            'take_id' => $takeId,
            'generation' => $runtime->process_generation,
        ]);

        $grant->sendTakeWith($request);

        return $grant->id;
    }

    /**
     * Cancels the writer's take: a take still on its way never issues a grant, and a grant it issued is released.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function cancel(string $agentId, ActorReference $writer, string $takeId): string
    {
        $runtime = $this->lockedRuntime($agentId);
        $grant = $this->takeOf($writer, $takeId);

        if ($grant->status->isHolding()) {
            $grant->release($this->send($runtime, DriverOperation::CancelTake, "cancel:{$takeId}", [
                'take_id' => $takeId,
            ]));
        }

        return $grant->id;
    }

    /**
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function renew(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        CarbonImmutable $now,
    ): string {
        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);
        $grant->renew($now);

        $this->send($runtime, DriverOperation::TakeControl, 'renew:'.Str::ulid(), [
            'take_id' => $grant->take_id,
            'grant_id' => $grantId,
            'renew' => true,
        ]);

        return $grant->id;
    }

    /**
     * Gives the input back; the answer stays releasing until the host revoked the grant.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function release(
        string $agentId,
        ActorReference $writer,
        string $grantId,
    ): string {
        $runtime = $this->lockedRuntime($agentId);
        $grant = $this->grantOf($writer, $grantId);

        if ($grant->status->isHolding()) {
            $grant->release($this->send($runtime, DriverOperation::ReleaseControl, "release:{$grantId}", [
                'take_id' => $grant->take_id,
                'grant_id' => $grantId,
            ]));
        }

        return $grant->id;
    }

    /**
     * Sends text or Enter through the writer's grant, at exactly the next sequence and for the screen revision the
     * writer saw; the host checks the prompt again before it writes.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function input(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        TerminalInput $input,
        CarbonImmutable $now,
    ): string {
        if ($input->isOverPasteBound()) {
            throw TerminalControlRefused::pasteTooLarge(TerminalInput::PASTE_BYTE_LIMIT);
        }

        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);
        $this->assertCarriesOut($runtime, $input->type);
        $this->takeSequence($grant, $input->sequence);

        $this->send($runtime, DriverOperation::TerminalInput, "input:{$grant->grant_id}:{$input->sequence}", [
            'grant_id' => $grant->grant_id,
            'sequence' => $input->sequence,
            'screen_revision' => $input->screenRevision,
            'text' => $input->text,
            'enter' => $input->shouldEnter,
            'type' => $input->type->value,
            'key' => $input->key?->value,
            'rows' => $input->rows,
            'columns' => $input->columns,
        ]);

        return $grant->id;
    }

    /**
     * Carries out the writer's choice for the unsent line, at exactly the next sequence.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function choose(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        TerminalDraftChoice $choice,
        int $sequence,
        CarbonImmutable $now,
    ): string {
        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);
        $this->takeSequence($grant, $sequence);

        $this->send($runtime, DriverOperation::DraftChoice, "choose:{$grant->grant_id}:{$sequence}", [
            'grant_id' => $grant->grant_id,
            'sequence' => $sequence,
            'choice' => $choice->value,
        ]);

        return $grant->id;
    }

    /**
     * Asks the host to close the capture barrier for a private entry; the field is offered once the host's receipt says
     * every sink confirmed. Only a host that advertises private entry gets the request.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function openPrivate(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        int $sequence,
        CarbonImmutable $now,
    ): string {
        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);
        $this->assertCarriesOut($runtime, TerminalInputType::Private);
        $this->takeSequence($grant, $sequence);

        $this->send($runtime, DriverOperation::OpenPrivateEntry, "input:{$grantId}:{$sequence}", [
            'grant_id' => $grantId,
            'sequence' => $sequence,
        ]);

        return $grant->id;
    }

    /**
     * Sends a private value to the host once, under its single-use submission id: the value already waits in the
     * cache (PrivateValues) until the host claims it, and the request row and its receipt name the submission alone.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function submitPrivate(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        PrivateSubmission $submission,
        CarbonImmutable $now,
    ): string {
        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);
        $this->assertCarriesOut($runtime, TerminalInputType::Private);
        $this->takeSequence($grant, $submission->sequence);

        $message = PrivateInputMessageData::from(
            ['grantId' => $grantId, 'sequence' => $submission->sequence, 'submissionId' => $submission->submissionId],
        );

        $this->send(
            $runtime,
            DriverOperation::PrivateInput,
            "input:{$grantId}:{$submission->sequence}",
            $message->toArray(),
        );

        return $grant->id;
    }

    /**
     * Leaves private entry without a value; the session stays redacted until the host sees a verified public redraw.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function cancelPrivate(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        CarbonImmutable $now,
    ): string {
        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);

        $this->send($runtime, DriverOperation::CancelPrivateEntry, 'private-cancel:'.Str::ulid(), [
            'grant_id' => $grantId,
        ]);

        return $grant->id;
    }

    /**
     * Asks the host to look at the screen again, as after an uncertain write; it never writes anything.
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    public function check(
        string $agentId,
        ActorReference $writer,
        string $grantId,
        CarbonImmutable $now,
    ): string {
        [$runtime, $grant] = $this->writingGrant($agentId, $writer, $grantId, $now);
        $this->send($runtime, DriverOperation::CheckScreen, 'check:'.Str::ulid(), ['grant_id' => $grant->grant_id]);

        return $grant->id;
    }

    /**
     * The writer's take as it stands, the grant the host issued once it did, and what became of the input at the
     * sequence when one is asked for.
     *
     * @throws TerminalControlRefused
     */
    public function receipt(
        ActorReference $writer,
        string $takeId,
        int $sequence,
        CarbonImmutable $now,
    ): TerminalControlData {
        $this->assertCanControl();
        $grant = $this->takeOf($writer, $takeId);

        if ($sequence === 0 || $grant->grant_id === null) {
            return $this->answerOf($grant, $now);
        }

        $sent = DriverRequest::query()->ofAgentRuntime($grant->agent_runtime_id)
            ->withIdempotencyKey("input:{$grant->grant_id}:{$sequence}")->first();

        $outcome = $sent === null
            ? TerminalReceiptOutcome::Unknown
            : TerminalReceiptOutcome::ofProgress($sent->progress);

        return TerminalControlData::from([
            ...$this->fieldsOf($grant, $now),
            'receipt' => ['sequence' => $sequence, 'outcome' => $outcome, 'achievedSize' => $sent?->actual_binding],
        ]);
    }

    /**
     * Retires every grant and pending take of the runtime, whoever holds it, before the runtime is stopped; each is
     * revoked at the host ahead of the stop.
     */
    public function revokeRuntime(AgentRuntime $runtime, CarbonImmutable $now): void
    {
        $grants = TerminalGrant::query()->acrossActors()->holdingRuntime($runtime->id, $now)->get();

        foreach ($grants as $grant) {
            $this->revoke($runtime, $grant);
        }
    }

    /**
     * Retires every grant the viewer holds on the agent, as when they may no longer inspect it, and revokes each at
     * its host.
     */
    public function revokeAllFor(string $agentId, ActorReference $viewer, CarbonImmutable $now): void
    {
        $grants = TerminalGrant::query()->withRuntimeSession()->ownedBy($viewer)->ofAgent($agentId)
            ->get()->filter(fn (TerminalGrant $grant) => $grant->holdsAt($now));

        foreach ($grants as $grant) {
            $this->revoke($grant->runtime, $grant);
        }
    }

    /**
     * The writer's grant when it may still write: control is checked again, and a grant whose session, generation or
     * lifetime ended is refused; the host's own grant has lapsed by then, so nothing it refuses can still be written.
     *
     * @return array{AgentRuntime, TerminalGrant}
     *
     * @throws TerminalControlRefused
     * @throws TerminalViewRefused
     */
    private function writingGrant(string $agentId, ActorReference $writer, string $grantId, CarbonImmutable $now): array
    {
        $this->assertCanControl();
        $runtime = $this->lockedRuntime($agentId);
        $grant = $this->grantOf($writer, $grantId);

        if (! $grant->writesFor($runtime, $now)) {
            throw TerminalControlRefused::grantEnded();
        }

        return [
            $runtime,
            $grant,
        ];
    }

    /**
     * @throws TerminalControlRefused
     */
    private function grantOf(ActorReference $writer, string $grantId): TerminalGrant
    {
        $grant = TerminalGrant::query()->ownedBy($writer)->withGrantId($grantId)->first();

        if ($grant === null) {
            throw TerminalControlRefused::grantEnded();
        }

        return $grant;
    }

    private function revoke(AgentRuntime $runtime, TerminalGrant $grant): void
    {
        if (! $grant->status->isHolding()) {
            return;
        }

        $grant->retire($this->send($runtime, DriverOperation::ReleaseControl, "retire:{$grant->take_id}", [
            'take_id' => $grant->take_id,
            'grant_id' => $grant->grant_id,
        ]));
    }

    /**
     * Refuses a key or a paste for a host that does not carry that type of input out.
     *
     * @throws TerminalControlRefused
     */
    private function assertCarriesOut(AgentRuntime $runtime, TerminalInputType $type): void
    {
        $host = Host::query()->whereKey($runtime->host_id)->sole();

        if (! $host->carriesOutBrowserInputOf($type)) {
            throw TerminalControlRefused::watchOnly();
        }
    }

    /**
     * @throws TerminalControlRefused
     */
    private function takeSequence(TerminalGrant $grant, int $sequence): void
    {
        if ($sequence !== $grant->next_sequence) {
            throw TerminalControlRefused::sequenceGap($grant->next_sequence);
        }

        $grant->takeSequence();
    }

    /**
     * @throws TerminalControlRefused
     */
    private function takeOf(ActorReference $writer, string $takeId): TerminalGrant
    {
        $grant = TerminalGrant::query()->ownedBy($writer)->ofTake($takeId)->first();

        if ($grant === null) {
            throw TerminalControlRefused::unknownTake();
        }

        return $grant;
    }

    /**
     * @throws TerminalControlRefused
     */
    private function assertCanControl(): void
    {
        if (! $this->canControl()) {
            throw TerminalControlRefused::inspectOnly();
        }
    }

    private function canControl(): bool
    {
        $allowed = [AccessType::Edit];

        return $this->authorizer->filterActions(AgentTerminalControlPolicy::class, Agent::class, $allowed) !== [];
    }

    /**
     * The agent's current runtime, locked, so takes, releases and inputs of one runtime never interleave.
     *
     * @throws TerminalViewRefused
     */
    private function lockedRuntime(string $agentId): AgentRuntime
    {
        $runtime = $this->runtimes->of($agentId);

        return AgentRuntime::query()->withSession()->whereKey($runtime->id)->lockForUpdate()->sole();
    }

    /**
     * Queues the operation for the runtime's host as a control request, which it takes before any turn.
     *
     * @param  array<string, string|int|bool|null>  $fields
     */
    private function send(AgentRuntime $runtime, DriverOperation $operation, string $key, array $fields): DriverRequest
    {
        return $this->requests->append(
            new StackTarget($runtime->session->agent_id, $runtime->agent_session_id),
            $operation,
            $key,
            DriverRequestPayload::terminalControl($fields),
        );
    }

    /**
     * The writer's control of one grant row as it stands now, as a control command left it.
     */
    public function answerFor(ActorReference $writer, string $grantRowId, CarbonImmutable $now): TerminalControlData
    {
        $terminalGrant = TerminalGrant::query()->ownedBy($writer)->whereKey($grantRowId)->sole();

        return $this->answerOf($terminalGrant, $now);
    }

    private function answerOf(TerminalGrant $grant, CarbonImmutable $now): TerminalControlData
    {
        return TerminalControlData::from($this->fieldsOf($grant, $now));
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldsOf(TerminalGrant $grant, CarbonImmutable $now): array
    {
        $host = Host::query()->whereKey($grant->host_id)->sole();

        return [
            'takeId' => $grant->take_id,
            'grantId' => $grant->grant_id,
            'status' => $grant->status,
            'expiresInSeconds' => max(0, (int) ceil($now->diffInSeconds($grant->expires_at, false))),
            'nextSequence' => $grant->next_sequence,
            'isPrivateEntry' => $host->carriesOutBrowserInputOf(TerminalInputType::Private),
        ];
    }
}
