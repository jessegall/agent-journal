<?php

declare(strict_types=1);

namespace Tests\Machinery\Hooks;

use App\States\StackInspectionQuery;
use Tests\Fixtures\Hooks\ScriptedState;
use Tests\Fixtures\Hooks\SubjectIds;
use Tests\Support\CommittedHookStack;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestIds;
use Tests\TestCase;

#[TestsMachinery(StackInspectionQuery::class)]
final class StackInspectionQueryTest extends TestCase
{
    use CommittedHookStack;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->pushState($this->target, $this->task(42));
        $this->journal->pushState($this->target, ScriptedState::passing());
    }

    public function test_a_user_sees_the_frames_bottom_first_and_the_last_walk_as_it_ran(): void
    {
        $this->replyStop();
        $stdout = $this->replyStop();

        $inspection = $this->actingAs($this->journal->owner()->ownerUser())->getJson(
            '/hooks/stacks/'.TestIds::of(1).'/'.TestIds::of(10),
        )->assertOk()->json();

        $this->assertSame(
            [TestIds::of(1), TestIds::of(10), 'active'],
            [$inspection['agentId'], $inspection['sessionId'], $inspection['status']],
        );
        $this->assertSame(
            [
                'core.root',
                'core.profile',
                'core.sessions.turn',
                'core.messages.root',
                'core.projects.root',
                'core.tools.root',
                'test.tasks',
                'guide',
            ],
            array_column($inspection['frames'], 'typeKey'),
        );
        $session = ['id' => TestIds::of(10), 'runNumber' => 0];
        $this->assertSame(
            [$session, $session, $session, $session, $session, $session, ['id' => SubjectIds::of('42'), 'runNumber' => 1], null],
            array_column($inspection['frames'], 'subject'),
        );
        $this->assertSame([true, false, false, false, false, false, false, false], array_column($inspection['frames'], 'isBottom'));
        $this->assertSame('hook-call-2', $inspection['lastCall']['hookId']);
        $this->assertSame('deny', $inspection['lastCall']['reply']);
        $this->assertSame($stdout, $inspection['lastCall']['stdout']);
    }

    public function test_the_walk_shows_only_the_states_it_requested(): void
    {
        $this->replyStop();

        $steps = $this->actingAs($this->journal->owner()->ownerUser())->getJson(
            '/hooks/stacks/'.TestIds::of(1).'/'.TestIds::of(10),
        )->json('lastCall.steps');

        $this->assertSame([['guide', 'delegate'], ['test.tasks', 'deny']], array_map(
            fn (array $step) => [$step['stateType'], $step['reply']],
            $steps,
        ));
    }

    public function test_a_stack_without_replied_calls_shows_no_last_call(): void
    {
        $inspection = $this->actingAs($this->journal->owner()->ownerUser())->getJson(
            '/hooks/stacks/'.TestIds::of(1).'/'.TestIds::of(10),
        )->assertOk()->json();

        $this->assertArrayNotHasKey('lastCall', $inspection);
    }

    public function test_a_stack_that_does_not_exist_is_not_found(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->getJson('/hooks/stacks/1/99')->assertNotFound();
    }
}
