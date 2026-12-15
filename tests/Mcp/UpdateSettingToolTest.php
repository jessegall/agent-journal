<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\UpdateSettingTool;

#[ToolTest(UpdateSettingTool::class)]
final class UpdateSettingToolTest extends EngineTestCase
{
    public function test_an_agent_cannot_turn_on_a_setting_only_a_user_changes(): void
    {
        $this->actor();

        $refusal = SettingRefused::forUsers(PublishAgentFilesAutomatically::AUTOMATIC);

        JournalServer::tool(UpdateSettingTool::class, [
            'key' => PublishAgentFilesAutomatically::AUTOMATIC,
            'value' => 'true',
        ])
            ->assertHasErrors([$refusal->getMessage()]);
    }
}
