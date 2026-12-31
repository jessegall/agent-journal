<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/waiting-starts.sh')]
final class WaitingStartsScriptTest extends EngineTestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/waiting-starts-'.Str::random(8);
        File::ensureDirectoryExists("{$this->folder}/data/journal");
        File::put("{$this->folder}/data/journal/machine-mark", "0123456789abcdef\n");
        File::put("{$this->folder}/data/journal/current", "client\n");
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_service_names_its_machine_as_a_terminal_there_does(): void
    {
        $this->takeStarts();

        $this->assertFileExists("{$this->folder}/storage/installation/starts-service/{$this->mark()}");
    }

    public function test_a_signal_of_the_journal_runs_the_terminal_files_it_sent_last(): void
    {
        $requests = "{$this->folder}/storage/installation/requests/starts-wanted";
        $clients = "{$this->folder}/data/journal/journals/http---localhost-54700";
        File::ensureDirectoryExists($requests);
        File::put("{$requests}/{$this->mark()}", '1');
        File::ensureDirectoryExists("{$clients}/newest");
        File::put("{$clients}/current", "newest\n");
        File::put("{$clients}/newest/take-starts.sh", "printf taken > '{$this->folder}/taken'\n");

        $this->takeStarts('wait');

        $this->assertSame('taken', File::get("{$this->folder}/taken"));
    }

    /**
     * Runs one round of the service, and what follows it in the same shell.
     */
    private function takeStarts(string $then = ':'): void
    {
        $script = '. domain/Terminals/resources/terminal/lib/digest.sh && . scripts/lib/service-report.sh '
            .'&& . scripts/lib/waiting-starts.sh && take_waiting_starts "$1"; '.$then;

        Process::path(base_path())
            ->env(['XDG_DATA_HOME' => "{$this->folder}/data"])
            ->run(['sh', '-c', $script, 'sh', $this->folder])
            ->throw();
    }

    /**
     * What the journal keeps of the machine: a digest of the name its terminals give, made of its secret and the address.
     */
    private function mark(): string
    {
        $name = substr(hash('sha256', '0123456789abcdef localhost:54700'), 0, 32);

        return hash('sha256', $name);
    }
}
