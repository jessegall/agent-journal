<?php

declare(strict_types=1);

namespace Tests\Machinery\Models;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Eloquent\ChildChangeGuard;
use App\Support\Eloquent\Exceptions\ChildChangedOutsideParent;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
        $turn = $this->session->createSessionTurn($this->request()) ?? $this->fail('No turn was reserved.');

        $turn->run('container-1');

        $this->assertSame(SessionTurnStatus::Running, $turn->refresh()->status);
    }

    public function test_a_child_made_by_its_constructor_outside_its_parent_is_refused(): void
    {
        $this->expectException(ChildChangedOutsideParent::class);

        SessionTurn::create($this->session, $this->request());
    }

    public function test_a_write_on_a_childs_query_outside_its_parent_is_refused(): void
    {
        $turn = $this->session->createSessionTurn($this->request()) ?? $this->fail('No turn was reserved.');

        $this->expectException(ChildChangedOutsideParent::class);

        SessionTurn::query()->whereKey($turn->id)->update(['container_name' => 'by-hand']);
    }

    public function test_a_delete_on_a_childs_query_outside_its_parent_is_refused(): void
    {
        $turn = $this->session->createSessionTurn($this->request()) ?? $this->fail('No turn was reserved.');

        $this->expectException(ChildChangedOutsideParent::class);

        SessionTurn::query()->whereKey($turn->id)->delete();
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
