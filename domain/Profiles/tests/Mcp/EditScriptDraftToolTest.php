<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Mcp\Tools\EditScriptDraftTool;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptValidation;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(EditScriptDraftTool::class)]
final class EditScriptDraftToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments(['profile' => 'agent', 'request_key' => 'script-one', 'working_version' => 0, 'start' => 0, 'before' => '', 'after' => 'example'])
            ->reply(EditScriptDraftCommand::class, ProfileDraftData::fromValidation(StartProfileKey::fromString('agent'), 0, ScriptSource::none(), new ScriptValidation([], [], null, '', ''), 1))
            ->expects(EditScriptDraftCommand::class);
    }
}
