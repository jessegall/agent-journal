<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Bus\LeftMessageSender;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Models\PendingExtensionChange;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(StopExtensionInstallCommand::class)]
final class StopExtensionInstallCommandTest extends EngineTestCase
{
    use SeedsExtensions;
    use WritesUpdaterReports;

    #[TestWith(['build', true])]
    #[TestWith(['tables', true])]
    #[TestWith(['switch', false])]
    public function test_the_stop_names_the_change_and_is_written_until_the_switch_over(string $step, bool $isWritten): void
    {
        $change = $this->approvedChange();
        $id = Str::lower($change->target_id);

        $this->writeReport('status', "change=install\nid={$id}\nrunning=yes\nstep={$step}\n");
        $this->dispatch(new StopExtensionInstallCommand($change->id));

        $this->assertSame($isWritten, File::exists($this->stopFile()));

        if ($isWritten) {
            $this->assertSame($change->id, trim(File::get($this->stopFile())));
        }
    }

    public function test_a_stop_of_a_change_another_one_followed_does_nothing(): void
    {
        $this->approvedChange();

        $this->dispatch(new StopExtensionInstallCommand('01hzzzzzzzzzzzzzzzzzzzzzzz'));

        $this->assertFileDoesNotExist($this->stopFile());
        $this->assertNull(PendingExtensionChange::query()->sole()->stopped_at);
    }

    public function test_a_stop_that_is_rolled_back_is_never_written(): void
    {
        $change = $this->approvedChange();

        DB::listen(static function (QueryExecuted $query): void {
            if (str_starts_with($query->sql, 'update "pending_extension_changes"')) {
                throw new RuntimeException('Cut off before the commit.');
            }
        });

        try {
            $this->dispatch(new StopExtensionInstallCommand($change->id));

            $this->fail('The stop was not cut off.');
        } catch (RuntimeException) {
        }

        $this->assertFileDoesNotExist($this->stopFile());
        $this->assertNull(PendingExtensionChange::query()->sole()->stopped_at);
    }

    #[TestWith(['cut short'])]
    #[TestWith(['not written'])]
    public function test_a_stop_that_never_reached_the_updater_still_keeps_it_from_taking_the_install(string $fault): void
    {
        $change = $this->approvedChange();

        $this->stopAndLoseTheFile($change->id, $fault);

        $this->assertFileDoesNotExist($this->stopFile());
        $this->assertNotSame(0, $this->askForFiles($change->target_id, $change->id));
        $this->assertNull($change->refresh()->handed_over_at);
        $this->assertNull(ExtensionVersion::query()->findOrFail($change->target_id)->used_at);
    }

    public function test_a_stop_that_was_not_written_is_written_once_the_outbox_sends_it_again(): void
    {
        $change = $this->approvedChange();

        $this->stopAndLoseTheFile($change->id, 'cut short');

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame($change->id, trim(File::get($this->stopFile())));
    }

    public function test_a_stopped_removal_is_not_taken_over_and_keeps_its_yes(): void
    {
        $this->reportFolder();
        $this->actingOwner();

        $this->installsList(['box-labels' => $this->keptVersion('box-labels')]);

        $extension = Extension::query()->sole();

        $this->dispatch(new UninstallExtensionCommand($extension->id, false, true));

        $change = PendingExtensionChange::query()->sole();

        $this->stopAndLoseTheFile($change->id, 'not written');
        $this->forgetSharedServices();

        $code = Artisan::call('journal:extension-removal', ['extension' => $extension->id, 'change' => $change->id]);

        $this->assertNotSame(0, $code);
        $this->assertNull($extension->refresh()->removal_used_at);
    }

    public function test_the_change_that_was_followed_by_another_takes_nothing_of_that_one_over(): void
    {
        $first = $this->approvedChange();

        $this->dispatch(new StopExtensionInstallCommand($first->id));
        File::delete(config('journal.updates.folder').'/requests/extension-request');
        $this->travel(1)->minutes();
        $this->dispatch(new InstallExtensionCommand($first->target_id));

        $next = PendingExtensionChange::query()->sole();

        $this->assertNotSame(0, $this->askForFiles($first->target_id, $first->id));
        $this->assertNull($next->refresh()->handed_over_at);
        $this->assertSame(0, $this->askForFiles($next->target_id, $next->id));
        $this->assertNotNull($next->refresh()->handed_over_at);
    }

    /**
     * Stops the change while the updater's stop file cannot be written whole.
     */
    private function stopAndLoseTheFile(string $changeId, string $fault): void
    {
        $this->app->instance(Filesystem::class, new class($fault === 'cut short') extends Filesystem
        {
            public function __construct(private readonly bool $writesHalf) {}

            public function put($path, $contents, $lock = false)
            {
                if (! str_contains($path, 'extension-stop')) {
                    return parent::put($path, $contents, $lock);
                }

                if (! $this->writesHalf) {
                    throw new RuntimeException('The disk is gone.');
                }

                return parent::put($path, substr($contents, 0, 10), $lock);
            }
        });
        $this->forgetSharedServices();

        $this->dispatch(new StopExtensionInstallCommand($changeId));

        $this->app->instance(Filesystem::class, new Filesystem());
        $this->forgetSharedServices();
    }

    private function askForFiles(string $versionId, string $changeId): int
    {
        $this->forgetSharedServices();

        return Artisan::call('journal:extension-files', ['version' => $versionId, 'change' => $changeId]);
    }

    private function approvedChange(): PendingExtensionChange
    {
        $this->reportFolder();
        $this->actingOwner();

        $this->dispatch(new InstallExtensionCommand($this->keptVersion('box-labels')->id));

        return PendingExtensionChange::query()->sole();
    }

    private function stopFile(): string
    {
        return config('journal.updates.folder').'/requests/extension-stop';
    }
}
