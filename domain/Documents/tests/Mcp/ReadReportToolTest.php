<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Mcp\Tools\ReadReportTool;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent reads a report.
 */
#[TestsMcpTool(ReadReportTool::class)]
final class ReadReportToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Writer');

        $report = $journal->runAs(
            'Writer',
            new CreateReportCommand(
                title: 'Trace',
                abstract: 'The cause.',
                body: "# Trace\nFound it.",
                projectId: TestProjectFactory::local()->id,
            ),
        )->get();

        return ToolCall::by($start)->arguments(['report_id' => $report->number]);
    }
}
