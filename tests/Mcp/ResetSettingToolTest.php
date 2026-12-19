<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ResetSettingTool;
use Domain\Memory\States\MemoryRootState;

#[ToolTest(ResetSettingTool::class)]
final class ResetSettingToolTest extends EngineTestCase
{
    public function test_an_agent_puts_a_setting_back_to_its_default(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::SESSION_START_MEMORY_LIMIT, 5));

        JournalServer::tool(ResetSettingTool::class, ['key' => MemoryRootState::SESSION_START_MEMORY_LIMIT])
            ->assertHasNoErrors()
            ->assertSee(__('core.mcp.command_tool.done'));

        $this->assertDatabaseMissing('setting_values', ['key' => MemoryRootState::SESSION_START_MEMORY_LIMIT]);
    }

    public function test_an_agent_cannot_reset_a_setting_only_a_user_changes(): void
    {
        $this->actor();

        $refusal = SettingRefused::forUsers(PublishAgentFilesAutomatically::AUTOMATIC);

        JournalServer::tool(ResetSettingTool::class, ['key' => PublishAgentFilesAutomatically::AUTOMATIC])
            ->assertHasErrors([$refusal->getMessage()]);
    }
}
