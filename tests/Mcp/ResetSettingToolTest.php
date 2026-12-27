<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ResetSettingTool;
use Domain\Memory\States\MemoryRootState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResetSettingTool::class)]
final class ResetSettingToolTest extends EngineTestCase
{
    public function test_an_agent_puts_a_setting_back_to_its_default(): void
    {
        $this->actingOwner();

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED, 5));

        JournalServer::tool(ResetSettingTool::class, ['key' => MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED])
            ->assertHasNoErrors()
            ->assertSee(__('core.mcp.command_tool.done'));

        $this->assertDatabaseMissing('setting_values', ['key' => MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED]);
    }

    public function test_an_agent_cannot_reset_a_setting_only_a_user_changes(): void
    {
        $this->actor();

        $refusal = SettingRefused::forUsers(AutomaticPublishing::SETTING);

        JournalServer::tool(ResetSettingTool::class, ['key' => AutomaticPublishing::SETTING])
            ->assertHasErrors([$refusal->getMessage()]);
    }
}
