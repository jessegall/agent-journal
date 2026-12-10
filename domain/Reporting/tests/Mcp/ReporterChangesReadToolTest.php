<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Mcp;

use Carbon\CarbonImmutable;
use Domain\Reporting\Mcp\Tools\ReporterChangesReadTool;
use Domain\Reporting\ReportingDomain;
use Domain\Reporting\Tests\Fixtures\ReporterFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
        $start = $journal->owner()->signedStart('Reporter');
        $journal->fixtures(ReporterFixtureBuilder::class)->run('Reporter', $until->subHours(4), $until);

        return ToolCall::by($start);
    }
}
