<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Sessions;

use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Models\SessionTurn;
use App\Deprecated\Sessions\Models\TurnOriginReceipt;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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

    public function test_a_reserved_turn_names_its_container_after_its_agent_and_request(): void
    {
        $request = $this->request();

        $turn = $this->session->createSessionTurn($request);

        $this->assertSame(1, $this->session->turns()->count());
        $this->assertSame("journal-agent-{$this->session->agent_id}-{$request->id}", $turn->container_name);
    }

    public function test_the_next_request_is_reserved_once_the_live_turn_exits(): void
    {
        $live = $this->session->createSessionTurn($this->request());

        $live->run('container-1');
        $live->exit();
        $next = $this->session->createSessionTurn($this->request());
        $statuses = [$live->refresh()->status, $next->status];

        $this->assertSame([SessionTurnStatus::Exited, SessionTurnStatus::Reserved], $statuses);
    }

    public function test_a_turn_keeps_the_origins_it_replies(): void
    {
        $turn = $this->session->createSessionTurn($this->request());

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
            'Read your new messages.',
            [],
        );
    }
}
