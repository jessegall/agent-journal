<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(StopExtensionInstallCommand::class)]
final class StopExtensionInstallCommandTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['build', true])]
    #[TestWith(['tables', true])]
    #[TestWith(['switch', false])]
    public function test_the_stop_is_written_until_the_switch_over(string $step, bool $isWritten): void
    {
        $this->writeReport('status', "change=install\nid=01hzzzzzzzzzzzzzzzzzzzzzzz\nrunning=yes\nstep={$step}\n");

        $this->actor();
        $this->dispatch(new StopExtensionInstallCommand());

        $this->assertSame($isWritten, File::exists(config('journal.updates.folder').'/requests/extension-stop'));
    }
}
