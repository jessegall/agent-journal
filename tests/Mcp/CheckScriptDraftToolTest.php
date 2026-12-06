<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Tools\CheckScriptDraftTool;
use App\Profiles\Commands\CheckScriptDraft\CheckScriptDraftCommand;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\ProfileKey;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Dtos\ScriptCheck;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(CheckScriptDraftTool::class)]
final class CheckScriptDraftToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments(['profile' => 'agent', 'request_key' => 'script-one', 'working_version' => 1])
            ->reply(CheckScriptDraftCommand::class, ProfileDraftData::fromCheck(ProfileKey::fromString('agent'), 0, ScriptSource::none(), new ScriptCheck([], [], null, '', ''), 1))
            ->expects(CheckScriptDraftCommand::class);
    }
}
