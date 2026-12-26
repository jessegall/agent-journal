<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\ToolCardBuilder;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\EngineTest;

#[EngineTest(ToolCardBuilder::class)]
final class ToolCardBuilderTest extends TestDomainTestCase
{
    public function test_a_state_that_answers_tools_without_saying_so_beforehand_has_to_see_every_call(): void
    {
        $card = $this->app->make(ToolCardBuilder::class)->cardOf([new BoxValidationState()], ToolCaller::ofRun('run-1', isObserved: false));

        $this->assertTrue($card->responseTo(new HookCall('PreToolUse', [], ToolType::Read))->isEmpty());
    }

    public function test_a_finished_state_says_nothing(): void
    {
        $state = new BoxValidationState();

        $state->isDone = true;

        $this->assertSame([], $this->app->make(ToolCardBuilder::class)->cardOf([$state], ToolCaller::ofRun('run-1', isObserved: false))->frames);
    }
}
