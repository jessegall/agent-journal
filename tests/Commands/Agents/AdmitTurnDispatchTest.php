<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AdmitTurnDispatch\AdmitTurnDispatchCommand;
use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Agents\Data\TurnDispatchClaim;
use App\Agents\Models\AgentSession;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\TurnDispatch;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The dispatcher's child admits the turn it holds: the first turn of a session is reserved to start, a turn meeting the
 * session's live turn waits, and a claim another child took admits nothing.
 */
#[TestsCommand(AdmitTurnDispatchCommand::class)]
final class AdmitTurnDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_first_turn_is_reserved_to_start_and_the_next_waits_for_it(): void
    {
        $session = $this->sessionOfMain();
        $first = $this->requested($session, 'Go on.');
        $second = $this->requested($session, 'And then.');

        $isFirstAdmitted = $this->admit($this->claim());
        $isSecondAdmitted = $this->admit($this->claim());

        $waiting = TurnDispatch::query()->findOrFail($second->id);
        $this->assertSame([true, false], [$isFirstAdmitted, $isSecondAdmitted]);
        $this->assertSame(SessionTurnStatus::Reserved, SessionTurnResolver::ofRequest($first->id)->optional()->resolve()->getOrElse(null)?->status);
        $this->assertSame([null, true], [$waiting->claim, $waiting->due_at?->isFuture()]);
    }

    public function test_a_claim_another_child_took_admits_nothing(): void
    {
        $request = $this->requested($this->sessionOfMain(), 'Go on.');
        $this->claim();

        $isAdmitted = $this->admit(new TurnDispatchClaim($request->id, '00000000-0000-4000-8000-000000000000'));

        $this->assertFalse($isAdmitted);
        $this->assertNull(SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null));
    }

    private function sessionOfMain(): AgentSession
    {
        $agent = $this->journal->owner()->createAgent('Main');

        return AgentSessionResolver::liveOf($agent->id)->optional()->resolve()->getOrElse(null) ?? $this->fail('No session.');
    }

    private function requested(AgentSession $session, string $prompt): TurnRequest
    {
        $request = TurnRequest::forSession($session, $prompt, []);
        TurnDispatch::create($request);

        return $request;
    }

    private function claim(): TurnDispatchClaim
    {
        $claim = $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'turn dispatch claim',
            new ClaimTurnDispatchCommand(),
        );

        return $claim ?? $this->fail('Nothing was due.');
    }

    private function admit(TurnDispatchClaim $claim): bool
    {
        return $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'turn preparation',
            new AdmitTurnDispatchCommand($claim->id, $claim->claim),
        );
    }
}
