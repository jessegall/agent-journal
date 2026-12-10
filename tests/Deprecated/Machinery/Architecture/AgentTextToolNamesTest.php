<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Agents\Contracts\Domains\JournalToolNameList;
use App\Deprecated\Mcp\Tools\OutputsReadTool;
use App\Deprecated\Mcp\Tools\ShellRequestProveTool;
use App\Deprecated\Mcp\Tools\ShellRequestSampleTool;
use App\Deprecated\Mcp\Tools\ShellRequestShowTool;
use App\Deprecated\Mcp\Tools\ShellTypeProposeTool;
use Tests\Architecture\TestCase;

/**
 * Agents use the journal through its tools, and the command line is for the user at a terminal: no text in app, a
 * domain or the agent texts names a journal command line, except the files that write for the user's terminal.
 */
final class AgentTextToolNamesTest extends TestCase
{
    public function test_the_tools_the_texts_name_are_in_the_catalogue(): void
    {
        $named = [
            OutputsReadTool::NAME,
            ShellTypeProposeTool::NAME,
            ShellRequestShowTool::NAME,
            ShellRequestSampleTool::NAME,
            ShellRequestProveTool::NAME,
        ];

        $this->assertSame($named, array_values(array_intersect($named, $this->app->make(JournalToolNameList::class)->toolNames())));
    }
}
