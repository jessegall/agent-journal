<?php

declare(strict_types=1);

namespace Tests\Engine;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

/**
 * The web server a recorded journal answers with, started by a script that lets nothing break it off, as the installer.
 */
#[TestSubject(RecordedDocker::class)]
final class RecordedDockerTest extends EngineTestCase
{
    /**
     * The folder with the recording and the script.
     */
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/recorded-docker-test-'.Str::random(8);
        $port = random_int(20_000, 60_000);

        $call = [
            'arguments' => ['up'],
            'output' => '',
            'error' => '',
            'exit' => 0,
            'serves' => true,
        ];

        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/recording.json", json_encode([$call], JSON_THROW_ON_ERROR));
        File::put("{$this->folder}/start.sh", "trap '' INT TERM HUP\necho APP_PORT={$port} > .env\ndocker up\n");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));
    }

    public function test_a_stop_ends_the_web_server_and_removes_the_folder(): void
    {
        $docker = RecordedDocker::fromFile("{$this->folder}/recording.json");

        $this->assertSame(0, $docker->run("{$this->folder}/start.sh")->exitCode);

        $server = $this->serverOf($docker->home);

        $this->assertTrue($this->isRunning($server));

        $docker->stop();

        $this->awaitEndOf($server);
        $this->assertDirectoryDoesNotExist($docker->home);
    }

    public function test_the_web_server_of_a_killed_test_run_ends_and_its_folder_goes_with_the_next_one(): void
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            $docker = Tests\Support\RecordedDocker::fromFile("{$argv[1]}/recording.json");
            $docker->run("{$argv[1]}/start.sh");
            echo $docker->home;
            sleep(60);
            PHP;

        // The killed run and this one share a temporary folder, as those of one computer do.
        $run = Process::path(base_path())
            ->env(['TMPDIR' => sys_get_temp_dir()])
            ->start([PHP_BINARY, '-r', $code, '--', $this->folder]);

        while ($run->output() === '' && $run->running()) {
            Sleep::for(20)->milliseconds();
        }

        $home = $run->output();
        $server = $this->serverOf($home);

        $this->assertTrue($this->isRunning($server));

        $run->signal(SIGKILL);

        // Asking takes the ended run from the list of processes; until then it still seems to be there.
        while ($run->running()) {
            Sleep::for(10)->milliseconds();
        }

        $this->awaitEndOf($server);

        RecordedDocker::missing()->stop();

        $this->assertDirectoryDoesNotExist($home);
    }

    /**
     * The process id of the web server of the world in the folder.
     */
    private function serverOf(string $home): int
    {
        return (int) File::get("{$home}/docker-state/servers.pid");
    }

    /**
     * Waits until the program is gone.
     */
    private function awaitEndOf(int $id): void
    {
        while ($this->isRunning($id)) {
            Sleep::for(20)->milliseconds();
        }
    }

    /**
     * Whether the program runs; one that ended and that nobody waited for does not.
     */
    private function isRunning(int $id): bool
    {
        $status = (string) @file_get_contents("/proc/{$id}/stat");

        return $status !== '' && ! str_contains($status, ') Z ');
    }
}
