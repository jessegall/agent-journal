<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Http\Pages\PluginRunPage;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\PageTest;

#[PageTest(PluginRunPage::class)]
final class PluginRunPageTest extends PluginPageTestCase
{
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

    public function test_findings_stand_by_file_with_the_words_the_checker_gave(): void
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
            [
                'path' => 'app/A.php',
                'line' => 3,
                'rule' => 'line-width',
                'text' => '<b>Too wide</b>',
            ],
            [
                'path' => 'app/B.php',
                'line' => 9,
                'rule' => 'made-up',
                'text' => '',
            ],
            [
                'path' => 'app/A.php',
                'line' => 12,
                'rule' => 'line-width',
                'text' => '',
            ],
        ]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('run.outcome.label', trans_choice('plugins.states.findings', 3))
            ->where('run.outcome.lines', [trans_choice('plugins.outcomes.in_files', 2)])
            ->where('findings.files.0.path', 'app/A.php')
            ->has('findings.files.0.findings', 2)
            ->where('findings.files.0.findings.0.text', '<b>Too wide</b>')
            ->where('findings.files.1.findings.0.rule', 'made-up')
            ->where('run.coverage.missed', 0)
            ->where('run.coverage.skipped', [])
            ->where('run.coverage.leftOut.0.reason', __('plugins.reasons.reads-beyond-one-file'))
            ->etc());
    }

    public function test_five_thousand_findings_come_a_page_at_a_time_with_the_most_of_a_rule_and_a_folder_first(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'findings'], self::findingsIn(5000));

        DB::enableQueryLog();

        $page = $this->get($this->addressOf($run));

        $reads = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $query): bool => str_contains($query, 'select * from "plugin_findings"'),
        );

        $this->assertCount(1, $reads);
        $this->assertStringContainsString('limit 50', (string) array_first($reads));

        $page->assertInertia(fn (AssertableInertia $page) => $page
            ->where('findings.total', 5000)
            ->where('findings.listed', 5000)
            ->where('findings.rules.0.label', 'narrow')
            ->where('findings.rules.0.count', 4000)
            ->where('findings.rules.1.count', 1000)
            ->where('findings.folders.0.label', 'app/Many')
            ->where('findings.folders.0.count', 4500)
            ->where('findings.pager.lastPage', 100)
            ->etc());

        $this->assertSame(50, self::linesOn($page));
        $this->assertSame(50, self::linesOn($this->get($this->addressOf($run, ['page' => 100]))));
    }

    public function test_the_counts_narrow_the_findings_to_a_rule_and_a_folder_and_widen_them_again(): void
    {
        $run = $this->checkRunOf($this->choice, ['state' => 'findings'], self::findingsIn(100));

        $rule = $this->get($this->addressOf($run, ['page' => 2]))->inertiaProps('findings.rules.1.href');

        $this->assertStringNotContainsString('page=', $rule);

        $ofRule = $this->follow($run, $rule);

        $ofRule->assertInertia(fn (AssertableInertia $page) => $page
            ->where('findings.listed', 20)
            ->has('findings.rules', 2)
            ->where('findings.rules.1.isChosen', true)
            ->where('findings.folders.0.count', 10)
            ->etc());

        $ofBoth = $this->follow($run, $ofRule->inertiaProps('findings.folders.0.href'));

        $this->assertSame(10, $ofBoth->inertiaProps('findings.listed'));
        $this->assertSame(10, self::linesOn($ofBoth));

        $widened = $this->follow($run, $ofBoth->inertiaProps('findings.folders.0.href'));

        $this->assertSame(20, $widened->inertiaProps('findings.listed'));
    }

    public function test_the_findings_narrow_to_the_files_changed_since_the_check(): void
    {
        $changed = $this->createStub(DriverRunStore::class);
        $changed->method('changedPathsSince')->willReturn(['agent' => ['./app/Many/File0.php', 'app/Clean.php']]);
        $this->app->instance(DriverRunStore::class, $changed);

        $working = $this->createStub(WorkingProjectReader::class);
        $working->method('projectOf')->willReturn(new Some($this->choice->projectId));
        $working->method('checkoutOf')->willReturn($this->choice->checkoutId);
        $this->app->instance(WorkingProjectReader::class, $working);

        $run = $this->checkRunOf($this->choice, ['state' => 'findings', 'started_at' => now()], self::findingsIn(100));

        $page = $this->get($this->addressOf($run));

        $this->assertSame(1, $page->inertiaProps('findings.changed.count'));

        $narrowed = $this->follow($run, $page->inertiaProps('findings.changed.href'));

        $narrowed->assertInertia(fn (AssertableInertia $page) => $page
            ->where('findings.total', 100)
            ->where('findings.listed', 1)
            ->where('findings.changed.isChosen', true)
            ->has('findings.files', 1)
            ->where('findings.files.0.path', 'app/Many/File0.php')
            ->etc());
    }

    public function test_the_files_no_rule_reached_are_counted_by_reason_and_only_a_few_named(): void
    {
        $skipped = array_map(static fn (int $number): array => [
            'file' => "app/File{$number}.php",
            'rule' => CheckReport::EVERY_RULE,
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
            ->where('run.outcome.lines', [
                trans_choice('plugins.outcomes.rules_missed', 1),
                trans_choice('plugins.outcomes.files_missed', 1),
            ])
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

        $this->assertSame([], $this->get($this->addressOf($run))->inertiaProps('run.outcome.lines'));

        $run = $this->checkRunOf($this->choice, [
            'state' => 'running',
            'started_at' => now(),
            'files_checked' => 3000,
            'files_total' => 11320,
        ]);

        $lines = $this->get($this->addressOf($run))->inertiaProps('run.outcome.lines');

        $this->assertCount(1, $lines);
        $this->assertStringContainsString('3,000', $lines[0]);
        $this->assertStringContainsString('11,320', $lines[0]);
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
     * How many findings the page was sent.
     */
    private static function linesOn(TestResponse $page): int
    {
        return count(array_merge(...array_column($page->inertiaProps('findings.files'), 'findings')));
    }

    /**
     * Opens a link of the page of the run, which is a query alone.
     */
    private function follow(PluginCheckRun $run, string $href): TestResponse
    {
        return $this->get($this->addressOf($run).$href);
    }

    /**
     * The address of the page of the run.
     *
     * @param  PluginCheckRun  $run
     * @param  array<string, int>  $asked  what the address asks of the list
     * @return string
     */
    private function addressOf(PluginCheckRun $run, array $asked = []): string
    {
        return route('plugins.checks.show', [$run->plugin_id, $run->id, ...$asked]);
    }
}
