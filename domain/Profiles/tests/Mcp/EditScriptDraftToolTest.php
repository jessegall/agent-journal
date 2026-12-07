<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use Domain\Profiles\Mcp\Tools\EditScriptDraftTool;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use App\Profiles\ProfileKey;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptCheck;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(EditScriptDraftTool::class)]
final class EditScriptDraftToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments(['profile' => 'agent', 'request_key' => 'script-one', 'working_version' => 0, 'start' => 0, 'before' => '', 'after' => 'example'])
            ->reply(EditScriptDraftCommand::class, ProfileDraftData::fromCheck(ProfileKey::fromString('agent'), 0, ScriptSource::none(), new ScriptCheck([], [], null, '', ''), 1))
            ->expects(EditScriptDraftCommand::class);
    }
}
