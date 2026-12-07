<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Mcp;

use Domain\Sequences\Commands\CancelSequence\CancelSequenceCommand;
use Domain\Sequences\Mcp\Tools\CancelSequenceTool;
use Domain\Sequences\SequencesDomain;
use Domain\Sequences\Tests\Fixtures\SequenceFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(CancelSequenceTool::class)]
final class CancelSequenceToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $runs = $journal->fixtures(SequenceFixtureBuilder::class)->run('Release', ['Check the release.']);
        $run = $runs->startRun('Release', 'Builder')->runCalled('Release');

        return ToolCall::by($start)
            ->arguments(['sequence_run_id' => $run->id, 'request_key' => 'tool-1'])
            ->expects(CancelSequenceCommand::class, ['sequenceRunId' => $run->id]);
    }
}
