<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Mcp\JournalServer;
use App\Mcp\Tools\UpdateSettingTool;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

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

    #[TestWith(['agents.tool_uses_before_classifying', '12', 12])]
    #[TestWith(['tasks.agents_choose', 'true', true])]
    #[TestWith(['memory.review_marks', '5', [5]])]
    public function test_a_setting_takes_a_value_of_its_own_type(string $key, string $value, int|bool|array $stored): void
    {
        $this->actor();

        JournalServer::tool(UpdateSettingTool::class, ['key' => $key, 'value' => $value])->assertHasNoErrors();

        $this->assertSame($stored, SettingValue::query()->where('key', $key)->sole()->value);
    }
}
