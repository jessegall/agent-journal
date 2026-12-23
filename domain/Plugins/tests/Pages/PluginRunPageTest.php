<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginRunPage;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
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
            'findings' => [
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
            ],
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
        ]);

        $this->get($this->addressOf($run))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('run.outcome.label', trans_choice('plugins.states.findings', 3))
            ->where('run.outcome.lines', [trans_choice('plugins.outcomes.in_files', 2)])
            ->where('run.files.0.path', 'app/A.php')
            ->has('run.files.0.findings', 2)
            ->where('run.files.0.findings.0.text', '<b>Too wide</b>')
            ->where('run.files.1.findings.0.rule', 'made-up')
            ->where('run.coverage.missed', 0)
            ->where('run.coverage.skipped', [])
            ->where('run.coverage.leftOut.0.reason', __('plugins.reasons.reads-beyond-one-file'))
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
            ->where('run.coverage.skipped.0.reason', __('plugins.reasons.file-unreadable'))
            ->where('run.coverage.skipped.1.reason', __('plugins.reasons.rule-failed'))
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
     * The address of the page of the run.
     */
    private function addressOf(PluginCheckRun $run): string
    {
        return route('plugins.checks.show', [$run->plugin_id, $run->id]);
    }
}
