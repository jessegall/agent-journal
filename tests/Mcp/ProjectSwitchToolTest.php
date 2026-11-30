<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\SwitchAgentProject\SwitchAgentProjectCommand;
use App\Agents\Values\ProjectSwitched;
use App\Mcp\Tools\ProjectSwitchTool;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent asks to work in another of its projects, by the project's id and the revision it saw.
 */
#[TestsMcpTool(ProjectSwitchTool::class)]
final class ProjectSwitchToolTest extends McpToolEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Planner'))
            ->arguments(['project_id' => self::PROJECT, 'seen_revision' => 3, 'request_key' => 'switch-1'])
            ->reply(SwitchAgentProjectCommand::class, new ProjectSwitched(self::PROJECT, '/projects/books', 4))
            ->expects(SwitchAgentProjectCommand::class, ['projectId' => self::PROJECT, 'seenRevision' => 3]);
    }
}
