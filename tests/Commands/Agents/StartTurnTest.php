<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionPolicyResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Models\TurnOriginReceipt;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker admits a turn request once: it reserves the turn with its origins and shows the session starting;
 * a second request waits behind the live turn, the same request can resume its reservation, and a session whose
 * policy was never frozen takes no turn.
 */
#[TestsCommand(StartTurnCommand::class)]
final class StartTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_request_is_admitted_once_with_its_origins(): void
    {
        $session = $this->sessionOf($this->journal->owner()->createAgent('Main')->id);
        $request = TurnRequest::forSession($session, 'Go on.', ['message:1']);

        $first = $this->admit($request);
        $again = $this->admit($request);

        $turn = SessionTurnResolver::optionalById($request->id)->resolve()->getOrElse(null) ?? $this->fail('No turn was reserved.');
        $this->assertSame([TurnAdmission::Admitted, TurnAdmission::Admitted], [$first, $again]);
        $this->assertSame(['message:1'], TurnOriginReceipt::query()->where('turn_id', $turn->id)->orderBy('id')->pluck('origin_key')->all());
        $this->assertSame(TurnStatus::Starting, $session->refresh()->turn_status);
    }

    public function test_a_second_request_waits_behind_the_live_turn(): void
    {
        $session = $this->sessionOf($this->journal->owner()->createAgent('Main')->id);
        $this->admit(TurnRequest::forSession($session, 'Go on.', []));

        $this->assertSame(TurnAdmission::Busy, $this->admit(TurnRequest::forSession($session, 'And then.', [])));
    }

    public function test_an_ended_session_closes_the_request(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = $this->sessionOf($agent->id);
        $this->journal->asOwner(new StopAgentCommand($agent->id));

        $this->assertSame(TurnAdmission::Closed, $this->admit(TurnRequest::forSession($session, 'Go on.', [])));
    }

    public function test_a_session_without_a_frozen_policy_takes_no_turn(): void
    {
        $session = $this->sessionOf($this->journal->owner()->createAgent('Main')->id);
        SessionPolicyResolver::forSession($session->id)->one()->resolve()->delete();

        $this->expectException(StartRefused::class);

        $this->admit(TurnRequest::forSession($session, 'Go on.', []));
    }

    private function sessionOf(string $agentId): AgentSession
    {
        return AgentSessionResolver::liveFor($agentId)->optional()->resolve()->getOrElse(null) ?? $this->fail('The agent runs no session.');
    }

    private function admit(TurnRequest $request): TurnAdmission
    {
        return $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request))->get();
    }
}
