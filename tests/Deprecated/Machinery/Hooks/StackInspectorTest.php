<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Hooks;

use App\Deprecated\States\StackInspector;
use Tests\Fixtures\Hooks\ScriptedState;
use Tests\Fixtures\Hooks\SubjectId;
use Tests\Deprecated\Support\CommittedHookStack;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

#[TestsMachinery(StackInspector::class)]
final class StackInspectorTest extends TestCase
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
            '/hooks/stacks/'.TestId::of(1).'/'.TestId::of(10),
        )->assertOk()->json();

        $this->assertSame(
            [TestId::of(1), TestId::of(10), 'active'],
            [$inspection['agentId'], $inspection['sessionId'], $inspection['status']],
        );
        $actual = array_column($inspection['frames'], 'typeKey');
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
            $actual,
        );
        $session = ['id' => TestId::of(10), 'runNumber' => 0];
        $this->assertSame(
            [$session, $session, $session, $session, $session, $session, ['id' => SubjectId::of('42'), 'runNumber' => 1], null],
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
            '/hooks/stacks/'.TestId::of(1).'/'.TestId::of(10),
        )->json('lastCall.steps');

        $actual = array_map(
            fn (array $step) => [$step['stateType'], $step['reply']],
            $steps,
        );
        $this->assertSame([['guide', 'delegate'], ['test.tasks', 'deny']], $actual);
    }

    public function test_a_stack_without_replied_calls_shows_no_last_call(): void
    {
        $inspection = $this->actingAs($this->journal->owner()->ownerUser())->getJson(
            '/hooks/stacks/'.TestId::of(1).'/'.TestId::of(10),
        )->assertOk()->json();

        $this->assertArrayNotHasKey('lastCall', $inspection);
    }

    public function test_a_stack_that_does_not_exist_is_not_found(): void
    {
        $this->actingAs($this->journal->owner()->ownerUser())->getJson('/hooks/stacks/1/99')->assertNotFound();
    }
}
