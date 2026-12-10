<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellTypeProposeTool;
use App\Deprecated\Shell\Commands\ProposeRuleDeclaration\ProposeRuleDeclarationCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Processes\HoldsShellRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent proposes a rule for its held line from a declaration file: the tool sends the one propose command and shows the proposal it made.
 */
#[TestsMcpTool(ShellTypeProposeTool::class)]
final class ShellTypeProposeToolTest extends McpToolEntryTestCase
{
    use HoldsShellRequests;

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $request = $this->heldRequest($journal, $start);
        $file = $this->declarationFile('propose-1');
        $receipt = $journal->runAsStart($start, new ProposeRuleDeclarationCommand($request, $file))->get();

        return ToolCall::by($start)
            ->arguments(['request' => $request, 'declaration_file' => $file, 'request_key' => 'propose-2'])
            ->reply(ProposeRuleDeclarationCommand::class, $receipt)
            ->expects(ProposeRuleDeclarationCommand::class, [
                'shellRequestId' => $request,
                'declarationFile' => $file,
            ]);
    }
}
