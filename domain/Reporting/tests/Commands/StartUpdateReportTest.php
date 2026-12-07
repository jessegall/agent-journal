<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Commands;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Messages\Models\Message;
use App\Resolvers\Inboxes\InboxResolver;
use Carbon\CarbonImmutable;
use Domain\Reporting\Commands\StartUpdateReport\StartUpdateReportCommand;
use Domain\Reporting\Enums\ReporterRunStatus;
use Domain\Reporting\Exceptions\ReporterUnavailable;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Tests\Fixtures\ReporterFixtureBuilder;
use Domain\Reporting\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The owner's reporter starts on the window since the last report: a reporter agent, its running run and its job in
 * an inbox it shares with the owner; with no signed-in account on its provider it refuses.
 */
#[TestsCommand(StartUpdateReportCommand::class)]
final class StartUpdateReportTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['reporter_runs', 'agent_stacks', 'messages'];

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->now = CarbonImmutable::parse('2026-12-05 12:00');
        $this->journal->owner()->installProfiles()->installInboxes()->useServerClockAt($this->now);
    }

    public function test_the_first_report_reads_the_interval_before_now_with_a_reporter_and_its_job(): void
    {
        $this->journal->account('Claude')->signInAccount('Claude');

        $run = $this->start();

        $agent = Agent::query()->whereKey($run->actor_id)->sole();
        $this->assertSame('reporter', $agent->profile_key->key);
        $this->assertSame(ReporterRunStatus::Running, $run->status);
        $this->assertSame($this->now->subHours(4)->toIso8601String(), $run->window_from->toIso8601String());
        $this->assertSame($this->now->toIso8601String(), $run->window_until->toIso8601String());
        $job = Message::query()->sole();
        $this->assertTrue(InboxResolver::one($job->inbox_id)->resolve()->hasActiveMember(ActorReference::forAgent($agent->id)));
    }

    public function test_a_later_report_starts_where_the_last_one_ended(): void
    {
        $lastEnd = $this->now->subHour();
        $this->journal->account('Claude')->signInAccount('Claude')->createAgent('Earlier reporter', 'reporter');
        $this->journal->fixtures(ReporterFixtureBuilder::class)->run('Earlier reporter', $lastEnd->subHours(4), $lastEnd);

        $run = $this->start();

        $this->assertSame($lastEnd->toIso8601String(), $run->window_from->toIso8601String());
    }

    public function test_with_no_signed_in_account_the_reporter_is_refused(): void
    {
        $this->assertThrows(fn () => $this->start(), ReporterUnavailable::class);
        $this->assertSame(0, ReporterRun::query()->count());
    }

    private function start(): ReporterRun
    {
        $runId = $this->journal->asOwner(new StartUpdateReportCommand())->get()->id;

        return ReporterRun::query()->whereKey($runId)->sole();
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
