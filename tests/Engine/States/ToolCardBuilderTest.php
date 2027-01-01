<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\ToolCardBuilder;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ToolCardBuilder::class)]
final class ToolCardBuilderTest extends TestDomainTestCase
{
    public function test_a_receiver_that_handles_tools_without_declaring_rules_is_refused(): void
    {
        $state = new class extends ActorState
        {
            #[Hook(HookType::ToolRequested)]
            public function onToolRequested(): array
            {
                return [];
            }
        };

        $this->expectException(StateRefused::class);
        $this->expectExceptionMessage('ToolRuleSource');

        $this->app->make(ToolCardBuilder::class)->cardOf([$state], ToolCaller::ofRun('run-1'));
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

    public function test_the_card_says_what_a_refusal_says_while_hooks_wait(): void
    {
        $card = $this->app->make(ToolCardBuilder::class)->cardOf([], ToolCaller::ofRun('run-1'));

        $this->assertSame(__('core.prompts.catching_up'), $card->catchingUp->getOrElse(null));
    }

    public function test_a_finished_state_says_nothing(): void
    {
        $state = new BoxValidationState();

        $state->isDone = true;

        $this->assertSame([], $this->app->make(ToolCardBuilder::class)->cardOf([$state], ToolCaller::ofRun('run-1'))->frames);
    }
}
