<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Reporting\Commands\StartDueUpdateReport\StartDueUpdateReportCommand;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A due report starts once: with a signed-in account and no run in the interval; without an account nothing starts.
 */
#[TestsCommand(StartDueUpdateReportCommand::class)]
final class StartDueUpdateReportTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['reporter_runs', 'agent_stacks', 'messages'];

    protected function setUp(): void
    {
        parent::setUp();

        $now = CarbonImmutable::parse('2026-12-05 12:00');
        $this->journal->owner()->installProfiles()->installInboxes()->useServerClockAt($now);
    }

    public function test_a_due_report_starts_and_the_next_pass_in_its_interval_starts_none(): void
    {
        $this->journal->account('Claude')->signInAccount('Claude');

        $this->journal->asOwner(new StartDueUpdateReportCommand());
        $this->journal->asOwner(new StartDueUpdateReportCommand());

        $this->assertSame(1, ReporterRun::query()->count());
    }

    public function test_with_no_signed_in_account_no_report_starts(): void
    {
        $this->journal->asOwner(new StartDueUpdateReportCommand());

        $this->assertSame(0, ReporterRun::query()->count());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
