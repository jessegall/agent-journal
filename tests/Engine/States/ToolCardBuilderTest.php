<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\ToolCardBuilder;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CardResponse;

#[TestSubject(ToolCardBuilder::class)]
final class ToolCardBuilderTest extends TestDomainTestCase
{
    public function test_a_state_that_answers_tools_without_saying_so_beforehand_has_to_see_every_call(): void
    {
        $card = $this->app->make(ToolCardBuilder::class)->cardOf([new BoxValidationState()], ToolCaller::ofRun('run-1'));

        $this->assertTrue(CardResponse::of($card, new HookCall('PreToolUse', [], ToolType::Read))->isEmpty());
    }

    #[TestWith([true, true, true])]
    #[TestWith([true, false, false])]
    #[TestWith([false, true, false])]
    public function test_the_lines_are_shown_to_the_user_in_a_terminal_while_the_setting_is_on(
        bool $isInTerminal,
        bool $isOn,
        bool $isShown,
    ): void {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(ProviderHookProtocol::SHOW_CONTEXT, $isOn));

        $card = $this->app->make(ToolCardBuilder::class)->cardOf([], ToolCaller::ofRun('run-1', $isInTerminal));

        $this->assertSame($isShown, $card->showsLines);
    }

    public function test_a_finished_state_says_nothing(): void
    {
        $state = new BoxValidationState();

        $state->isDone = true;

        $this->assertSame([], $this->app->make(ToolCardBuilder::class)->cardOf([$state], ToolCaller::ofRun('run-1'))->frames);
    }
}
