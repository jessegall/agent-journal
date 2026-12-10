<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ValidateScriptDraft\ValidateScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Mcp\Tools\ValidateScriptDraftTool;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptValidation;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(ValidateScriptDraftTool::class)]
final class ValidateScriptDraftToolTest extends McpToolEntryTestCase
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
            ->reply(ValidateScriptDraftCommand::class, ProfileDraftData::fromValidation(StartProfileKey::fromString('agent'), 0, ScriptSource::none(), new ScriptValidation([], [], null, '', ''), 1))
            ->expects(ValidateScriptDraftCommand::class);
    }
}
