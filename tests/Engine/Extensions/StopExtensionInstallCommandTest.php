<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use App\Engine\Extensions\Models\PendingExtensionChange;
use Illuminate\Database\Events\QueryExecuted;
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
