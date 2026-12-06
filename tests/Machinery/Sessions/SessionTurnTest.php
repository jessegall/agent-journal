<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A session takes one live turn at a time: the same request reserved twice keeps one row, another request meets the
 * live claim and wins nothing until the turn exits or fails, each turn keeps the exact origins it answers, and a
 * session started before its policy was frozen takes no turn.
 */
#[TestsMachinery(SessionTurn::class)]
final class SessionTurnTest extends TestCase
{
    use RefreshHookDatabase;

    private AgentSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = AgentSessionResolver::liveOf($this->journal->owner()->createAgent('Main')->id)->optional()->resolve()->getOrElse(null)
            ?? $this->fail('The agent runs no session.');
    }

    public function test_the_same_request_reserved_twice_keeps_one_record(): void
    {
        $request = $this->request();

        $first = SessionTurn::create($request);
        $again = SessionTurn::create($request);

        $this->assertSame([$first?->id, 1], [$again?->id, SessionTurn::query()->count()]);
        $this->assertSame("journal-agent-{$this->session->agent_id}-{$request->id}", $first?->container_name);
    }

    public function test_another_request_waits_until_the_live_turn_exits(): void
    {
        $live = SessionTurn::create($this->request());

        $this->assertNull(SessionTurn::create($this->request()));

        $live?->run('container-1');
        $live?->exit();
        $next = SessionTurn::create($this->request());

        $this->assertSame([SessionTurnStatus::Exited, SessionTurnStatus::Reserved], [$live?->refresh()->status, $next?->status]);
    }

    public function test_a_turn_keeps_the_exact_origins_it_replies(): void
    {
        $turn = SessionTurn::create($this->request()) ?? $this->fail('No turn was reserved.');

        TurnOriginReceipt::create($turn, 'message:1');
        TurnOriginReceipt::create($turn, 'message:1');
        TurnOriginReceipt::create($turn, 'notice:2');

        $this->assertSame(['message:1', 'notice:2'], TurnOriginReceipt::query()->where('turn_id', $turn->id)->orderBy('id')->pluck('origin_key')->all());
    }

    public function test_a_session_without_a_frozen_policy_takes_no_turn(): void
    {
        SessionPolicy::query()->where('session_id', $this->session->id)->delete();
        $this->expectException(StartRefused::class);

        SessionTurn::create($this->request());
    }

    private function request(): TurnRequest
    {
        return new TurnRequest(
            strtolower((string) Str::ulid()),
            $this->session->agent_id,
            $this->session->id,
            1,
            null,
            'Read your new messages.',
            [],
        );
    }
}
