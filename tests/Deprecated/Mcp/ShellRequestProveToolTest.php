<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellRequestProveTool;
use App\Deprecated\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Processes\HoldsShellRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent proves a reader on its runs: the tool sends the one prove command and names the proof it made.
 */
#[TestsMcpTool(ShellRequestProveTool::class)]
final class ShellRequestProveToolTest extends McpToolEntryTestCase
{
    use HoldsShellRequests;

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $request = $this->heldRequest($journal, $start);
        $run = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments([
                'request' => $request,
                'reader_revision' => 'reader-1',
                'runs' => [$run],
                'request_key' => 'prove-1',
            ])
            ->reply(ProveReaderCommand::class, new RecordIdentity('core.processes.reader-proof', (string) Str::ulid()))
            ->expects(ProveReaderCommand::class, [
                'requestId' => $request,
                'readerRevisionId' => 'reader-1',
                'runIds' => [$run],
            ]);
    }
}
