<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Http\AppContext\Resolvers\UpdateBarDataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\UpdateLogDialog;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateBarDataResolver::class)]
final class UpdateBarDataResolverTest extends EngineTestCase
{
    private const string INSTALLED = '1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const string NEWEST = '2222222bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_a_working_update_shows_its_step_and_when_it_started(): void
    {
        $started = time() - 112;
        $lines = "step=install\nstarted={$started}\nbeat=".time()."\ntarget=".self::NEWEST;
        $status = $this->statusLines('yes', 'running', $lines);

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.status', UpdateBarStatus::Working->value)
            ->where('updateBar.headline', __('core.pages.settings.update_bar.headline.working', [
                'commit' => '2222222',
            ]))
            ->where('updateBar.detail', null)
            ->where('updateBar.stepNumber', 2)
            ->where('updateBar.steps', ['build', 'install', 'restart'])
            ->where('updateBar.startedAt', CarbonImmutable::createFromTimestamp($started)->toIso8601String())
            ->where('updateBar.logAction', null)
            ->etc());
    }

    public function test_a_build_shows_its_part_the_time_of_its_step_and_when_the_updater_last_wrote(): void
    {
        $stepped = time() - 240;
        $beat = time() - 2;
        $lines = 'step=build'."\nstarted=".($stepped - 60)."\nstepped={$stepped}\nbeat={$beat}";
        $status = $this->statusLines('yes', 'running', $lines);
        $log = '#9 [hooks build 2/2] RUN cargo build --package hooks --package file-edits'
            ."\n#9 14.2    Compiling hooks v0.1.0\n";

        $this->writeStatus($status, $log);

        $this->actor();

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.stepLabel', 'Building')
            ->where('updateBar.detail', null)
            ->where('updateBar.startedAt', CarbonImmutable::createFromTimestamp($stepped)->toIso8601String())
            ->etc());
    }

    public function test_a_restarting_update_says_the_journal_restarts(): void
    {
        $lines = "step=restart\nstarted=".time()."\nbeat=".time()."\ntarget=".self::NEWEST;
        $status = $this->statusLines('yes', 'running', $lines);

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.headline', __('core.pages.settings.update_bar.headline.restarting'))
            ->where('updateBar.stepNumber', 3)
            ->etc());
    }

    public function test_an_update_that_ended_well_lately_shows_as_done(): void
    {
        $status = $this->statusLines('no', 'updated', 'started='.(time() - 200)."\ntarget=".self::NEWEST."\nfinished=".(time() - 60));

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.status', UpdateBarStatus::Done->value)
            ->where('updateBar.headline', __('core.pages.settings.update_bar.headline.done', ['commit' => '2222222']))
            ->where('updateBar.detail', null)
            ->where('updateBar.stepNumber', 0)
            ->etc());
    }

    public function test_an_update_that_failed_lately_names_its_step_and_links_the_updater_log(): void
    {
        $lines = 'step=build'."\nstarted=".(time() - 200)."\ntarget=".self::NEWEST."\nfinished=".(time() - 60);
        $status = $this->statusLines('no', 'failed', $lines);

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.status', UpdateBarStatus::Failed->value)
            ->where('updateBar.headline', __('core.pages.settings.update_bar.headline.failed', [
                'commit' => '2222222',
                'step' => 'building',
            ]))
            ->where('updateBar.detail', __('core.pages.settings.update_bar.detail.failed', ['commit' => '1111111']))
            ->where('updateBar.logAction.dialog.key', DialogReferenceData::to(UpdateLogDialog::class)->key)
            ->etc());
    }

    public function test_a_failed_update_says_why_it_failed(): void
    {
        $ended = "\ntarget=".self::NEWEST."\nfinished=".(time() - 60);
        $lines = 'step=restart'.$ended."\nreason=bind source path does not exist";

        $this->writeStatus($this->statusLines('no', 'failed', $lines));

        $this->actor();

        $kept = __('core.pages.settings.update_bar.detail.failed', ['commit' => '1111111']);

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.detail', $kept.' · bind source path does not exist')
            ->etc());
    }

    public function test_a_failed_update_that_reached_the_new_version_says_only_why(): void
    {
        $status = 'installed='.self::NEWEST."\nnewest=".self::NEWEST."\nrunning=no\nresult=failed\nstep=restart\n"
            .'target='.self::NEWEST."\nfinished=".(time() - 60)."\nreason=a service did not start\n";

        $this->writeStatus($status);

        $this->actor();

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar.detail', 'a service did not start')
            ->etc());
    }

    public function test_no_bar_shows_for_an_update_that_ended_long_ago_or_never_ran(): void
    {
        $this->actor();

        $old = $this->statusLines('no', 'updated', 'finished='.(time() - 3600)."\ntarget=".self::NEWEST);

        $this->writeStatus($old);

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar', null)
            ->etc());

        $this->writeStatus($this->statusLines('no', 'updated', ''));

        $this->get(route('accounts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('updateBar', null)
            ->etc());
    }

    /**
     * The status file's text: the commits, whether an update runs, its result and the other lines.
     */
    private function statusLines(string $running, string $result, string $others): string
    {
        $lines = 'installed='.self::INSTALLED."\nnewest=".self::NEWEST."\nrunning={$running}\nresult={$result}\n";

        return $lines.$others."\n";
    }

    /**
     * Writes the status file and the log of an updates folder the journal reads.
     */
    private function writeStatus(string $status, string $log = ''): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir("{$folder}/reports", 0777, true);

        file_put_contents("{$folder}/reports/status", $status);
        file_put_contents("{$folder}/reports/last.log", $log);
    }
}
