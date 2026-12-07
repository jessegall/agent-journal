<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A session takes one live turn at a time: the same request reserved twice keeps one row and answers the second
 * reservation nothing, another request meets the live claim and wins nothing until the turn exits or fails, and each
 * turn keeps the exact origins it answers.
 */
#[TestsMachinery(SessionTurn::class)]
final class SessionTurnTest extends TestCase
{
    use RefreshHookDatabase;

    private AgentSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = AgentResolver::one($this->journal->owner()->createAgent('Main')->id)->resolve()->liveSession
            ?? $this->fail('The agent runs no session.');
    }

    public function test_the_same_request_reserved_twice_keeps_one_record(): void
    {
        $request = $this->request();

        $first = $this->session->createSessionTurn($request);
        $again = $this->session->createSessionTurn($request);

        $this->assertSame([null, 1], [$again, $this->session->turns()->count()]);
        $this->assertSame("journal-agent-{$this->session->agent_id}-{$request->id}", $first?->container_name);
    }

    public function test_another_request_waits_until_the_live_turn_exits(): void
    {
        [$first, $second, $third] = [$this->request(), $this->request(), $this->request()];
        $live = $this->session->createSessionTurn($first) ?? $this->fail('No turn was reserved.');

        $refused = $this->session->createSessionTurn($second);

        $this->assertNull($refused);

        $live->run('container-1');
        $live->exit();
        $next = $this->session->createSessionTurn($third) ?? $this->fail('No next turn was reserved.');
        $statuses = [$live->refresh()->status, $next->status];

        $this->assertSame([SessionTurnStatus::Exited, SessionTurnStatus::Reserved], $statuses);
    }

    public function test_a_turn_keeps_the_exact_origins_it_replies(): void
    {
        $turn = $this->session->createSessionTurn($this->request()) ?? $this->fail('No turn was reserved.');

        $turn->createTurnOriginReceipt('message:1');
        $turn->createTurnOriginReceipt('message:1');
        $turn->createTurnOriginReceipt('notice:2');

        $this->assertSame(['message:1', 'notice:2'], TurnOriginReceipt::query()->where('turn_id', $turn->id)->orderBy('id')->pluck('origin_key')->all());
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
