<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\CommandRules\Commands\ProposeReader\ProposeReaderCommand;
use App\CommandRules\Values\RecordRule;
use App\Mcp\Tools\CommandRequestProposeReaderTool;
use App\Records\Enums\RecordRole;
use App\Values\ReaderDefinition;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Processes\HoldsCommandRequests;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent proposes a reader of its held request's output through its tools, as a contained agent with no console
 * must: the tool sends the one propose command with the definition it was given.
 */
#[TestsMcpTool(CommandRequestProposeReaderTool::class)]
final class CommandRequestProposeReaderToolTest extends McpToolEntryTestCase
{
    use HoldsCommandRequests;

    private const string OUTCOME_PATTERN = 'ok {name:word}';

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Runner');
        $request = $this->heldRequest($journal, $start);
        $text = json_encode(
            new ReaderDefinition([RecordRule::of(RecordRole::Outcome, self::OUTCOME_PATTERN)])->toArray(),
            JSON_THROW_ON_ERROR,
        );
        $definition = ReaderDefinition::from(json_decode($text, true, flags: JSON_THROW_ON_ERROR));

        return ToolCall::by($start)
            ->arguments([
                'request' => $request,
                'declaration_revision' => 1,
                'definition' => $text,
                'request_key' => 'reader-1',
            ])
            ->reply(ProposeReaderCommand::class, (string) Str::ulid())
            ->expects(ProposeReaderCommand::class, [
                'commandRequestId' => $request,
                'declarationRevision' => 1,
                'definition' => $definition,
            ]);
    }
}
