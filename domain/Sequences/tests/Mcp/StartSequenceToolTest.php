<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Mcp;

use Domain\Sequences\Commands\StartSequence\StartSequenceCommand;
use Domain\Sequences\Mcp\Tools\StartSequenceTool;
use Domain\Sequences\SequencesDomain;
use Domain\Sequences\Tests\Fixtures\SequenceFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(StartSequenceTool::class)]
final class StartSequenceToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $run = $journal->fixtures(SequenceFixtureBuilder::class)->createRun('Release', ['Check the release.']);
        $session = $journal->sessionOf('Builder');

        return ToolCall::by($start)
            ->arguments(['sequence_run_id' => $run->id, 'session_id' => $session->id, 'request_key' => 'tool-1'])
            ->expects(StartSequenceCommand::class, ['sequenceRunId' => $run->id, 'sessionId' => $session->id]);
    }
}
