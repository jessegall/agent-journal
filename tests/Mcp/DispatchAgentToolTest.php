<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\DispatchAgent\DispatchAgentCommand;
use App\Agents\Commands\DispatchAgent\Support\DispatchPending;
use App\Mcp\Tools\DispatchAgentTool;
use App\Values\ProfileKey;
use App\Values\ProjectOwner;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A running agent dispatches a subagent: the tool sends the one dispatch command with the profile, name, work and the
 * call's request key, and answers what the command answered.
 */
#[TestsMcpTool(DispatchAgentTool::class)]
final class DispatchAgentToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $parent = $journal->owner()->installProfiles()->signedStart('Main');

        return ToolCall::by($parent)
            ->arguments([
                'profile' => 'read-only-helper',
                'name' => 'Reviewer',
                'work' => 'Read the queue.',
                'request_key' => 'dispatch-1',
            ])
            ->reply(DispatchAgentCommand::class, new DispatchPending(
                '01JDISPATCHREQUEST00000001',
                'digest',
                ProjectOwner::ofProject($this->localProject()->id),
            ))
            ->expects(DispatchAgentCommand::class, [
                'requestKey' => 'dispatch-1',
                'profile' => ProfileKey::from('read-only-helper'),
                'name' => 'Reviewer',
                'work' => 'Read the queue.',
            ]);
    }
}
