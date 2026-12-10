<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Domain\Profiles\Mcp\Tools\SaveScriptRevisionTool;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(SaveScriptRevisionTool::class)]
final class SaveScriptRevisionToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->installProfiles()->signedStart('Editor', 'script-editor');

        return ToolCall::by($start)
            ->arguments(['profile' => 'agent', 'request_key' => 'script-one', 'working_version' => 1, 'saved_revision' => 0])
            ->reply(SaveScriptRevisionCommand::class, 1)
            ->expects(SaveScriptRevisionCommand::class);
    }
}
