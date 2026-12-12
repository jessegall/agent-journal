<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\PushActorState\PushActorStateCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StackWalk;
use App\Engine\Testing\Attributes\EngineTest;
use EngineTests\Fixtures\StockShelfCommand;
use PhpOption\None;

#[EngineTest(StackWalk::class)]
final class StackWalkTest extends TestDomainTestCase
{
    private Actor $someone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->someone = $this->actor();
    }

    public function test_the_first_hook_puts_the_root_of_the_actor_s_type_under_its_stack(): void
    {
        $this->listen('SessionStart');

        $this->assertSame(['shelves.root'], $this->stackTypes());
    }

    public function test_an_event_reaches_the_root_which_pushes_a_child(): void
    {
        $this->listen('SessionStart');

        $this->dispatch(new StockShelfCommand('First'));
        $this->dispatch(new StockShelfCommand('Second'));

        $this->assertSame(['shelves.check', 'shelves.root'], $this->stackTypes());
    }

    public function test_a_denying_frame_returns_with_its_reason_and_the_context_gathered(): void
    {
        $this->pushCollectionValidate();

        $response = $this->listen('PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertSame('No Rm', $response->reason->get());
        $this->assertSame('Tool use 1', $response->context);
    }

    public function test_a_behaviour_returns_on_its_state_s_frame(): void
    {
        $this->pushCollectionValidate();

        $response = $this->listen('Stop');

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertSame('Check the shelf first', $response->reason->get());
    }

    public function test_a_child_that_allows_ends_the_walk_above_its_parent(): void
    {
        $this->pushCollectionValidate();
        $this->listen('UserPromptSubmit');

        $response = $this->listen('PreToolUse', 'Rm');

        $this->assertSame(HookDecision::Allow, $response->decision);
        $this->assertSame(['shelves.note', 'shelves.check', 'shelves.root'], $this->stackTypes());
    }

    public function test_a_finished_state_goes_and_what_it_yields_is_sent_after_the_commit(): void
    {
        $this->pushCollectionValidate();

        $this->listen('PostToolUse');

        $this->assertSame(['shelves.root'], $this->stackTypes());
        $this->assertDatabaseHas('engine_shelves', ['label' => 'Checked shelf']);
    }

    private function listen(string $event, string $toolName = ''): HookResponse
    {
        $call = new HookCall($event, $toolName, None::create(), [], ToolType::Other, None::create());

        return $this->dispatch(new ListenHookCommand($this->someone->getKey(), $call));
    }

    private function pushCollectionValidate(): void
    {
        $this->listen('SessionStart');
        $values = ['actorId' => $this->someone->getKey()];
        $this->dispatch(new PushActorStateCommand($this->someone->getKey(), 'shelves.check', $values));
    }

    /**
     * @return list<string>
     */
    private function stackTypes(): array
    {
        return array_map(static fn (ActorFrame $frame): string => $frame->type, ActorFrame::stackOf($this->someone));
    }
}
