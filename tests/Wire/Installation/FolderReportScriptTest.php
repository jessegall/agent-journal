<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use App\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Support\Handover\OneTimeCode;
use Closure;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[OverTheWire]
final class FolderReportScriptTest extends TestCase
{
    use RefreshHookDatabase;

    private const string STATUS = 'connections.projects.folder-report-status';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-folder-report-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_terminal_waits_then_shows_the_confirmed_folder(): void
    {
        $terminal = $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );

        $this->assertSame(0, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertStringContainsString('confirmed', $terminal->getErrorOutput());
    }

    public function test_the_terminal_waits_then_reports_the_refused_folder(): void
    {
        $terminal = $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new CancelProjectExportAttemptCommand($attempt)),
        );

        $this->assertSame(1, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertStringContainsString('cancelled', $terminal->getErrorOutput());
    }

    /** @param Closure(string): mixed $decide */
    private function terminalAfter(Closure $decide): Process
    {
        $codes = $this->app->make(OneTimeCode::class);
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $attempt = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand($digest, null));
        $script = $this->get(route('connections.projects.folder-script', ['code' => $code]))->assertOk();
        $headers = ['Authorization' => "Bearer {$code}"];

        $reported = $this->postJson(route('connections.projects.folder-reports'), [
            'path' => $this->folder,
            'machine' => 'folder-reporter',
        ], $headers)->assertOk();
        $waiting = $this->get(route(self::STATUS), $headers)->assertOk();
        $decide($attempt);
        $decision = $this->get(route(self::STATUS), $headers)->assertOk();

        File::put("{$this->folder}/folder-report", (string) $reported->getContent());
        File::put("{$this->folder}/folder-waiting", (string) $waiting->getContent());
        File::put("{$this->folder}/folder-decision", (string) $decision->getContent());

        $docker = new MockDocker($this->folder);
        $terminal = new Process(['sh'], $this->folder, $docker->environment(), (string) $script->getContent(), 5);
        $terminal->run();
        $log = File::get("{$this->folder}/requests.log");

        $this->assertSame(2, substr_count($log, '/connections/projects/folder-report-status'));
        $this->assertStringContainsString(route('connections.projects'), $terminal->getErrorOutput());
        $this->assertStringNotContainsString($code, $terminal->getOutput().$terminal->getErrorOutput().$log);

        return $terminal;
    }
}
