<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Agents\Contracts\Domains\JournalToolNameList;
use App\Mcp\Tools\OutputsReadTool;
use App\Mcp\Tools\ShellRequestProveTool;
use App\Mcp\Tools\ShellRequestSampleTool;
use App\Mcp\Tools\ShellRequestShowTool;
use App\Mcp\Tools\ShellTypeProposeTool;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\AgentTextToolNameValidator;

/**
 * Agents use the journal through its tools, and the command line is for the user at a terminal: no text in app, a
 * domain or the agent texts names a journal command line, except the files that write for the user's terminal.
 */
final class AgentTextToolNamesTest extends TestCase
{
    public function test_no_agent_text_names_a_journal_command_line(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(AgentTextToolNameValidator::class));
    }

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
