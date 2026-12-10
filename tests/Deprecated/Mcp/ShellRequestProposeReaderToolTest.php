<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ShellRequestProposeReaderTool;
use App\Deprecated\Records\Enums\RecordRole;
use App\Deprecated\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Data\RecordRule;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Processes\HoldsShellRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent proposes a reader of its held request's output through its tools, as a contained agent with no console
 * must: the tool sends the one propose command with the definition it was given.
 */
#[TestsMcpTool(ShellRequestProposeReaderTool::class)]
final class ShellRequestProposeReaderToolTest extends McpToolEntryTestCase
{
    use HoldsShellRequests;

    private const string OUTCOME_PATTERN = 'ok {name:word}';

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $request = $this->heldRequest($journal, $start);
        $fields = new ReaderDefinition([RecordRule::of(RecordRole::Outcome, self::OUTCOME_PATTERN)])->toArray();
        $definition = ReaderDefinition::from($fields);

        return ToolCall::by($start)
            ->arguments([
                'request' => $request,
                'declaration_revision' => 1,
                'definition' => $fields,
                'request_key' => 'reader-1',
            ])
            ->reply(ProposeReaderCommand::class, (string) Str::ulid())
            ->expects(ProposeReaderCommand::class, [
                'shellRequestId' => $request,
                'declarationRevision' => 1,
                'definition' => $definition,
            ]);
    }
}
