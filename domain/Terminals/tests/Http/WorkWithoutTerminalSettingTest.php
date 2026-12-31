<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\SwitchWorkWithoutTerminal\SwitchWorkWithoutTerminalCommand;
use Domain\Terminals\Data\SwitchWorkWithoutTerminalData;
use Domain\Terminals\Http\Extensions\WorkWithoutTerminalSetting;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkWithoutTerminalSetting::class)]
final class WorkWithoutTerminalSettingTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_terminal_agent_has_the_switch_on_until_it_is_turned_off(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forAgent($run->actorId)->sole();
        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($run->actorId))->get();
        $setting = $this->app->make(WorkWithoutTerminalSetting::class);

        $this->assertTrue($setting->settingOf($agent)->get()->choices[0]->isCurrent);

        $this->dispatch(new SwitchWorkWithoutTerminalCommand($chat->id, SwitchWorkWithoutTerminalData::new(false)));

        $this->assertTrue($setting->settingOf($agent)->get()->choices[1]->isCurrent);
    }
}
