<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Http\Support\ExtensionRunReader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionRunReader::class)]
final class ExtensionRunReaderTest extends EngineTestCase
{
    use SeedsExtensions;
    use WritesUpdaterReports;

    public function test_an_install_under_way_shows_the_six_steps_and_stop(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->reportFolder();

        $this->dispatch(new InstallExtensionCommand($version->id));

        File::delete(config('journal.updates.folder').'/requests/extension-request');

        $this->writeRun($version, 'running', 'backup');

        $this->open($version, fn (AssertableInertia $page) => $page
            ->has('extensionInstall.run.steps', 6)
            ->where('extensionInstall.run.steps.1.state', 'done')
            ->where('extensionInstall.run.steps.2.state', 'now')
            ->where('extensionInstall.run.steps.3.state', 'waiting')
            ->has('extensionInstall.run.stop')
            ->etc());
    }

    public function test_each_step_that_is_done_says_how_long_it_took(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'running', 'backup', "times=fetch:100,build:104,backup:204\n");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run.steps.0.took', __('core.pages.settings.extensions.run.seconds', [
                'seconds' => 4,
            ]))
            ->where('extensionInstall.run.steps.1.took', __('core.pages.settings.extensions.run.minutes', [
                'minutes' => 1,
                'seconds' => 40,
            ]))
            ->where('extensionInstall.run.steps.2.took', null)
            ->etc());
    }

    public function test_the_switch_over_cannot_be_stopped(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'running', 'switch');

        $this->open($version, fn (AssertableInertia $page) => $page->where('extensionInstall.run.stop', null)->etc());
    }

    #[TestWith(['', 'not_back'])]
    #[TestWith(["back=yes\n", 'back'])]
    #[TestWith(["ran=yes\n", 'not_back'])]
    #[TestWith(["back=yes\nran=yes\n", 'ran'])]
    public function test_a_failed_install_says_what_is_back(string $more, string $key): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'failed', 'try', "reason=page\ndetail=A page failed.\n{$more}");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run.line', __("core.pages.settings.extensions.run.{$key}"))
            ->where('extensionInstall.run.isFailed', true)
            ->has('extensionInstall.run.retry')
            ->where('extensionInstall.run.footText', __('core.pages.settings.extensions.run.send', [
                'maker' => 'github.com/acme',
            ]))
            ->where('extensionInstall.run.report', fn (string $report) => str_starts_with($report, 'A page failed.'))
            ->etc());
    }

    public function test_a_cut_off_install_shows_as_failed_with_all_back(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'failed', 'build', "reason=interrupted\nback=yes\n");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run.isFailed', true)
            ->where('extensionInstall.run.line', __('core.pages.settings.extensions.run.back'))
            ->where('extensionInstall.run.report', fn (string $report) => str_starts_with($report, __('core.engine.extensions.failed.interrupted')))
            ->etc());
    }

    public function test_a_try_that_did_not_run_sends_nobody_to_the_maker(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'failed', 'build', "reason=try\nback=yes\n");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run.footText', null)
            ->where('extensionInstall.run.report', fn (string $report) => str_starts_with($report, __('core.engine.extensions.failed.try')))
            ->etc());
    }

    public function test_a_letter_cut_in_half_is_left_out(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');
        $half = substr('é', 0, 1);

        $this->writeRun($version, 'failed', 'page', "reason=page\ndetail=Caf{$half}\nback=yes\n");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run.report', fn (string $report) => str_starts_with($report, "Caf\n"))
            ->etc());
    }

    public function test_one_the_user_stopped_shows_the_look_again(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'failed', 'build', "reason=stopped\nback=yes\n");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run', null)
            ->where('extensionInstall.stoppedNotice', __('core.pages.settings.extensions.run.stopped'))
            ->etc());
    }

    #[TestWith(['requests/extension-request', ''])]
    #[TestWith(['reports/taken-extension-request', ' {taken}'])]
    public function test_an_install_asked_again_after_a_failure_shows_as_installing_at_once(
        string $file,
        string $time,
    ): void {
        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->writeRun($version, 'failed', 'try', "reason=stopped\nback=yes\n");

        $line = 'install '.Str::lower($version->id).str_replace('{taken}', (string) (time() + 5), $time);
        $path = config('journal.updates.folder')."/{$file}";

        File::ensureDirectoryExists(dirname($path));

        File::put($path, "{$line}\n");

        $this->open($version, fn (AssertableInertia $page) => $page
            ->where('extensionInstall.run.isFailed', false)
            ->where('extensionInstall.run.steps.0.state', 'waiting')
            ->where('extensionInstall.stoppedNotice', null)
            ->etc());
    }

    /**
     * Reports a run of the updater for the version.
     */
    private function writeRun(
        ExtensionVersionResource $version,
        string $result,
        string $step,
        string $more = '',
    ): void {
        $id = Str::lower($version->id);
        $running = $result === 'running' ? 'yes' : 'no';
        $now = time();

        $this->writeReport(
            'status',
            "change=install\nid={$id}\nrunning={$running}\nresult={$result}\nstep={$step}\nbeat={$now}\n"
                ."started={$now}\n{$more}",
        );
    }

    /**
     * @param  ExtensionVersionResource  $version
     * @param  callable  $assert
     * @return void
     */
    private function open(ExtensionVersionResource $version, callable $assert): void
    {
        $this->get(route('settings.extensions.versions', ['version' => $version->id]))->assertInertia($assert);
    }
}
