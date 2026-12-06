<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Mcp;

use Carbon\CarbonImmutable;
use Domain\Reporting\Mcp\Tools\ReporterChangesReadTool;
use Domain\Reporting\ReportingDomain;
use Domain\Reporting\Tests\Fixtures\ReporterFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The reporter reads the changes of its running run's window.
 */
#[TestsMcpTool(ReporterChangesReadTool::class)]
final class ReporterChangesReadToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ReportingDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $until = CarbonImmutable::now();
        $start = $journal->owner()->signedStart('Reporter', 'reporter');
        $journal->fixtures(ReporterFixtureBuilder::class)->run('Reporter', $until->subHours(4), $until);

        return ToolCall::by($start);
    }
}
