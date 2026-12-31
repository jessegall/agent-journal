<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Live\LiveGroup;
use Domain\Plugins\Data\SkippedRuleData;
use Domain\Plugins\Enums\CheckWaitReason;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Events\PluginRunEvent;
use Domain\Plugins\Http\Pages\PluginRunPage;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(PluginRunPage::class)]
final class PluginRunPageTest extends PluginPageTestCase
{
    use ReadsLiveEvents;

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run'], self::CHECKS);

        $this->choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
    }

    public function test_a_queued_check_can_be_cancelled_and_an_ended_one_started_again(): void
    {
        $address = $this->addressOf($this->checkRunOf($this->choice));
        $cancel = $this->get($address)->inertiaProps('run.actions.cancelHref');

        $this->assertNull($this->get($address)->inertiaProps('run.actions.retryHref'));

        $this->signIn($this->newActor());
        $this->post($cancel);
        $this->signIn($this->owner);

        $this->assertSame('queued', $this->get($address)->inertiaProps('run.outcome.state'));

        $this->post($cancel)->assertRedirect();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Run')
            ->where('run.outcome.state', 'cancelled')
            ->where('run.actions.cancelHref', null)
            ->whereNot('run.actions.retryHref', null)
            ->etc());
    }

    public function test_the_findings_follow_their_own_check_and_no_other_of_the_plugin(): void
    {
        $run = $this->checkRunOf($this->choice);

        $events = $this->liveEventsOf($this->addressOf($run), 'findings');

        $this->assertSame(
            [LiveGroup::listenedNameAt(PluginRunEvent::class, RecordReference::to(PluginCheckRun::class, $run->id))],
            $events,
        );
    }

    public function test_the_overview_counts_the_findings_by_rule_and_folder_and_names_a_few(): void
    {
        $run = $this->checkRunOf($this->choice, [
            'state' => 'findings',
            'coverage' => [
                'checked' => ['line-width', 'made-up'],
                'skipped' => [[
                    'file' => '',
                    'rule' => 'whole',
                    'reason' => 'reads-beyond-one-file',
                ]],
                'files' => ['app/A.php', 'app/B.php'],
                'isComplete' => true,
            ],
        ], [
            ['path' => 'app/A.php', 'line' => 3, 'rule' => 'line-width'],
            ['path' => 'app/B.php', 'line' => 9, 'rule' => 'made-up'],
            ['path' => 'app/A.php', 'line' => 12, 'rule' => 'line-width'],
        ]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('run.outcome.isPartial', false)
            ->where('run.rules', ['checked' => 2, 'total' => 2])
            ->where('run.files', ['checked' => 2, 'total' => 2])
            ->where('findings.totals', ['findings' => 3, 'files' => 2, 'rules' => 2, 'new' => null, 'gone' => null])
            ->where('findings.byRule.0.label', 'Line width')
            ->where('findings.byRule.0.count', 2)
            ->where('findings.byRule.1.label', 'Made up')
            ->where('findings.byFolder.0.label', 'app')
            ->where('findings.byFolder.0.count', 3)
            ->has('findings.all', 3)
            ->where('findings.all.0.path', 'app/A.php')
            ->where('findings.files', [])
            ->where('run.coverage.missed', 0)
            ->where('run.coverage.skipped', [])
            ->where('run.coverage.leftOut.0.reason', __('plugins.reasons.reads-beyond-one-file'))
            ->etc());
    }

    public function test_thousands_of_findings_are_counted_by_the_database_and_none_is_sent_itself(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'findings'], self::findingsIn(6804));

        DB::enableQueryLog();

        $page = $this->get($this->addressOf($run));

        $reads = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $query): bool => str_contains($query, 'select * from "plugin_findings"'),
        );

        $this->assertSame([], $reads);

        $page->assertInertia(fn (AssertableInertia $page) => $page
            ->where('findings.totals.findings', 6804)
            ->where('findings.totals.files', 6804)
            ->where('findings.byRule.0.label', 'Narrow')
            ->where('findings.byRule.0.count', 5443)
            ->where('findings.byRule.1.count', 1361)
            ->where('findings.byFolder.0.label', 'app/Many')
            ->where('findings.byFolder.0.count', 6123)
            ->where('findings.all', [])
            ->etc());

        $this->assertCount(100, $this->get($this->addressOf($run, ['view' => 'files']))->inertiaProps('findings.files'));
    }

    public function test_the_address_narrows_the_findings_to_rules_a_folder_and_a_part_of_the_file_name(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'findings'], self::findingsIn(100));

        $ofRule = $this->get($this->addressOf($run, ['rule' => ['wide'], 'view' => 'files']));

        $ofRule->assertInertia(fn (AssertableInertia $page) => $page
            ->where('findings.totals.findings', 100)
            ->where('findings.listed', 20)
            ->where('findings.isByFile', true)
            ->where('findings.filter.rules', ['wide'])
            ->has('findings.ruleChoices', 2)
            ->has('findings.byRule', 1)
            ->has('findings.files', 20)
            ->where('findings.files.0.rules.0.label', 'Wide')
            ->etc());

        $ofAll = $this->addressOf($run, ['rule' => ['wide', 'narrow'], 'folder' => 'app/Few', 'name' => 'file1']);

        $this->assertSame(2, $this->get($ofAll)->inertiaProps('findings.listed'));
    }

    public function test_a_file_that_is_opened_lists_its_findings(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'findings'], [
            ['path' => 'app/A.php', 'line' => 12, 'rule' => 'line-width'],
            ['path' => 'app/A.php', 'line' => 3, 'rule' => 'made-up'],
            ['path' => 'app/B.php', 'line' => 9, 'rule' => 'made-up'],
        ]);

        $page = $this->get($this->addressOf($run, ['view' => 'files', 'opened' => 'app/A.php']));

        $page->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('opened')
            ->reloadOnly('opened', fn (AssertableInertia $opened) => $opened
                ->where('opened.path', 'app/A.php')
                ->where('opened.lines.0.line', 3)
                ->where('opened.lines.0.rule', 'Made up')
                ->where('opened.lines.1.line', 12)
                ->has('opened.lines', 2)
                ->etc())
            ->etc());
    }

    public function test_new_and_gone_show_for_a_check_that_was_compared(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'findings', 'gone' => ['wide' => 4]], [
            ['path' => 'app/A.php', 'line' => 3, 'rule' => 'wide'],
            ['path' => 'app/B.php', 'line' => 9, 'rule' => 'wide'],
        ]);

        $run->findings()->where('path', 'app/B.php')->update(['is_new' => true]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('findings.totals.new', 1)
            ->where('findings.totals.gone', 4)
            ->where('findings.byRule.0.new', 1)
            ->where('findings.byRule.0.gone', 4)
            ->has('findings.newest', 1)
            ->where('findings.newest.0.path', 'app/B.php')
            ->etc());

        $this->assertSame(1, $this->get($this->addressOf($run, ['new' => 1]))->inertiaProps('findings.listed'));
    }

    public function test_a_check_that_goes_on_shows_the_findings_of_the_one_before_it(): void
    {
        $before = $this->checkRunOf($this->choice, ['state' => 'findings'], self::findingsIn(3));
        $run = $this->checkRunOf($this->choice, ['state' => 'running', 'started_at' => now()]);

        $this->assertSame($before->id, $this->get($this->addressOf($run))->inertiaProps('findings.runId'));
        $this->assertNull($this->get($this->addressOf($before))->inertiaProps('run.progress'));
    }

    public function test_a_check_that_found_nothing_names_the_checks_before_it(): void
    {
        $this->checkRunOf($this->choice, ['state' => 'findings', 'findings_count' => 3], self::findingsIn(3));
        $this->checkRunOf($this->choice, ['state' => 'failed']);

        $run = $this->checkRunOf($this->choice, ['state' => 'passed']);
        $checks = $this->get($this->addressOf($run))->inertiaProps('run.lastChecks');

        $this->assertSame([0, 3], array_column($checks, 'count'));
        $this->assertSame($run->id, $checks[0]['id']);
    }

    public function test_the_files_no_rule_reached_are_counted_by_reason_and_only_a_few_named(): void
    {
        $skipped = array_map(static fn (int $number): array => [
            'file' => "app/File{$number}.php",
            'rule' => SkippedRuleData::EVERY_RULE,
            'reason' => 'checker-timeout',
        ], range(1, 700));

        $run = $this->checkRunOf($this->choice, [
            'state' => 'incomplete',
            'coverage' => [
                'checked' => ['line-width'],
                'skipped' => $skipped,
                'isComplete' => false,
            ],
        ]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('run.coverage.missedFiles', 700)
            ->has('run.coverage.skippedFiles', 1)
            ->where('run.coverage.skippedFiles.0.count', 700)
            ->where('run.coverage.skippedFiles.0.reason', __('plugins.reasons.checker-timeout'))
            ->has('run.coverage.skippedFiles.0.files', 5)
            ->where('run.coverage.skipped', [])
            ->etc());
    }

    public function test_an_incomplete_check_says_which_files_and_rules_it_missed(): void
    {
        $run = $this->checkRunOf($this->choice, [
            'state' => 'incomplete',
            'coverage' => [
                'checked' => ['line-width'],
                'skipped' => [
                    [
                        'file' => 'app/A.php',
                        'rule' => '',
                        'reason' => 'file-unreadable',
                    ],
                    [
                        'file' => '',
                        'rule' => 'stopped',
                        'reason' => 'rule-failed',
                    ],
                ],
                'files' => [],
                'isComplete' => false,
            ],
        ]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('run.outcome.isPartial', true)
            ->where('run.rules', ['checked' => 1, 'total' => 2])
            ->where('run.files', ['checked' => 0, 'total' => 1])
            ->where('run.missedFolders', ['app'])
            ->where('run.coverage.missedFiles', 1)
            ->where('run.coverage.skippedFiles.0.reason', __('plugins.reasons.file-unreadable'))
            ->where('run.coverage.skippedFiles.0.files', ['app/A.php'])
            ->where('run.coverage.skipped.0.reason', __('plugins.reasons.rule-failed'))
            ->where('run.coverage.leftOut', [])
            ->etc());
    }

    public function test_a_running_check_shows_how_many_files_it_checked_so_far(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'running', 'started_at' => now()]);

        $this->assertNull($this->get($this->addressOf($run))->inertiaProps('run.progress'));

        $run = $this->checkRunOf($this->choice, [
            'state' => 'running',
            'started_at' => now(),
            'files_checked' => 3000,
            'files_total' => 11320,
        ]);

        $shown = $this->get($this->addressOf($run))->inertiaProps('run');

        $this->assertSame(['checked' => 3000, 'total' => 11320], $shown['progress']);
        $this->assertSame($run->fresh()->reach->filesLabel(11320), $shown['filesLabel']);
        $this->assertNotSame(RunReach::Project->filesLabel(11320), RunReach::Changes->filesLabel(11320));
    }

    #[DataProvider('reasons')]
    public function test_every_reason_a_check_falls_short_for_reads_in_words(string $state, string $reason): void
    {
        $values = $state === 'failed' ? ['reason' => $reason] : ['coverage' => ['reason' => $reason]];

        $run = $this->checkRunOf($this->choice, [
            'state' => $state,
            ...$values,
        ]);

        $words = __("plugins.reasons.{$reason}");

        $this->assertNotSame("plugins.reasons.{$reason}", $words);
        $this->assertSame($words, $this->get($this->addressOf($run))->inertiaProps('run.outcome.reason'));
    }

    public function test_a_check_says_what_it_waits_for_and_once_it_failed_only_why(): void
    {
        $run = $this->checkRunOf($this->choice);

        $run->waitFor(CheckWaitReason::Machine);

        $this->assertSame(__('plugins.reasons.no-machine'), $this->reasonShownOf($run));

        $this->seedAsCommand(static fn (): bool => $run->failQueued(PluginCheckRun::GRANT_CHANGED));

        $this->assertSame(__('plugins.reasons.grant-changed'), $this->reasonShownOf($run));
        $this->assertTrue($run->refresh()->waits_for->isEmpty());
    }

    public function test_a_check_cancelled_while_it_waited_gives_no_reason(): void
    {
        $run = $this->checkRunOf($this->choice);

        $run->waitFor(CheckWaitReason::Files);

        $this->seedAsCommand(static fn (): bool => $run->cancel());

        $this->assertNull($this->reasonShownOf($run));
    }

    public function test_a_checkout_that_is_not_there_is_unavailable_and_leads_to_the_project(): void
    {
        $run = $this->checkRunOf($this->choice, [
            'state' => 'failed',
            'reason' => 'unsupported-source',
        ]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('run.outcome.isUnavailable', true)
            ->where('run.outcome.label', __('plugins.states.unavailable'))
            ->where(
                'run.actions.checkoutHref',
                route('plugins.projects.show', [$run->plugin_id, $run->project_id]),
            )
            ->etc());
    }

    public function test_a_guessed_check_and_a_viewer_who_does_not_own_the_journal_find_nothing(): void
    {
        $run = $this->checkRunOf($this->choice);

        $this->get("/plugins/{$run->plugin_id}/checks/01jguessedaaaaaaaaaaaaaaaa")->assertNotFound();

        $this->assertHiddenFromOthers([$this->addressOf($run)]);
    }

    /**
     * The reason the page of the run gives now.
     */
    private function reasonShownOf(PluginCheckRun $run): string|null
    {
        return $this->get($this->addressOf($run))->inertiaProps('run.outcome.reason');
    }

    /**
     * Each reason the checker or the journal gives, with the state it ends a check in.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function reasons(): iterable
    {
        $incomplete = [
            'checker-failed',
            'checker-out-of-memory',
            'checker-timeout',
            'checker-unavailable',
            'no-php-files',
            'too-many-files',
            'unreadable-report',
        ];

        foreach ($incomplete as $reason) {
            yield $reason => ['incomplete', $reason];
        }

        foreach (['changing', 'enqueue-failed', 'grant-changed', 'unavailable', 'unsupported-source'] as $reason) {
            yield $reason => ['failed', $reason];
        }
    }

    /**
     * So many findings, each in a file of its own: one in ten in the smaller folder, one in five of the wider rule.
     *
     * @param  int  $count
     * @return list<array{rule: string, path: string, line: int, text: string}>
     */
    private static function findingsIn(int $count): array
    {
        return array_map(static fn (int $number): array => [
            'rule' => $number % 5 === 1 ? 'wide' : 'narrow',
            'path' => $number % 10 === 1 ? "app/Few/File{$number}.php" : "app/Many/File{$number}.php",
            'line' => 3,
            'text' => 'Look here',
        ], range(0, $count - 1));
    }

    /**
     * The address of the page of the run.
     *
     * @param  PluginCheckRun  $run
     * @param  array<string, mixed>  $asked  what the address asks of the list
     * @return string
     */
    private function addressOf(PluginCheckRun $run, array $asked = []): string
    {
        return route('plugins.checks.show', [$run->plugin_id, $run->id, ...$asked]);
    }
}
