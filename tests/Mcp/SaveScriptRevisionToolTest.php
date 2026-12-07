<?php

declare(strict_types=1);

namespace Tests\Mcp;

use Domain\Profiles\Mcp\Tools\SaveScriptRevisionTool;
use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(SaveScriptRevisionTool::class)]
final class SaveScriptRevisionToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments(['profile' => 'agent', 'request_key' => 'script-one', 'working_version' => 1, 'saved_revision' => 0])
            ->reply(SaveScriptRevisionCommand::class, 1)
            ->expects(SaveScriptRevisionCommand::class);
    }
}
