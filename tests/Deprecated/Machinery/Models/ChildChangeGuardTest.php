<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Models;

use App\Agents\Models\AgentSession;
use App\Deprecated\Models\Support\ChildChangeGuard;
use App\Deprecated\Models\Support\Exceptions\ChildChangedOutsideParent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Models\SessionTurn;
use Illuminate\Support\Str;
use Tests\Fixtures\ChildChanges\TurnMadeByHand;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A child row is made, written and deleted only through its parent: its parent's generated create passes, and its own
 * transitions pass; a constructor called by hand, and a write on its query, are refused.
 */
#[TestsMachinery(ChildChangeGuard::class)]
final class ChildChangeGuardTest extends TestCase
{
    use RefreshHookDatabase;

    private AgentSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = AgentResolver::one($this->journal->owner()->createAgent('Main')->id)->resolve()->liveSession
            ?? $this->fail('The agent runs no session.');
    }

    public function test_a_child_made_through_its_parent_and_changed_by_its_transition_passes(): void
    {
        $turn = $this->session->createSessionTurn($this->request());

        $turn->run('container-1');

        $this->assertSame(SessionTurnStatus::Running, $turn->refresh()->status);
    }

    public function test_a_child_made_by_its_constructor_outside_its_parent_is_refused(): void
    {
        $this->expectException(ChildChangedOutsideParent::class);

        TurnMadeByHand::in($this->session, $this->request());
    }

    public function test_a_write_on_a_childs_query_outside_its_parent_is_refused(): void
    {
        $turn = $this->session->createSessionTurn($this->request());

        $this->expectException(ChildChangedOutsideParent::class);

        SessionTurn::query()->whereKey($turn->id)->update(['container_name' => 'by-hand']);
    }

    public function test_a_delete_on_a_childs_query_outside_its_parent_is_refused(): void
    {
        $turn = $this->session->createSessionTurn($this->request());

        $this->expectException(ChildChangedOutsideParent::class);

        SessionTurn::query()->whereKey($turn->id)->delete();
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
