<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\CheckScriptDraft\CheckScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Mcp\Tools\CheckScriptDraftTool;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptCheck;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(CheckScriptDraftTool::class)]
final class CheckScriptDraftToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments(['profile' => 'agent', 'request_key' => 'script-one', 'working_version' => 1])
            ->reply(CheckScriptDraftCommand::class, ProfileDraftData::fromCheck(StartProfileKey::fromString('agent'), 0, ScriptSource::none(), new ScriptCheck([], [], null, '', ''), 1))
            ->expects(CheckScriptDraftCommand::class);
    }
}
