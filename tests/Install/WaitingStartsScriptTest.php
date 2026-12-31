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

    public function test_the_service_of_the_journal_says_its_machine_is_there_while_no_agent_waits(): void
    {
        $script = '. domain/Terminals/resources/terminal/lib/digest.sh && . scripts/lib/waiting-starts.sh '
            .'&& take_waiting_starts "$1"';

        Process::path(base_path())
            ->env(['XDG_DATA_HOME' => "{$this->folder}/data"])
            ->run(['sh', '-c', $script, 'sh', $this->folder])
            ->throw();

        $mark = hash('sha256', '0123456789abcdef');

        $this->assertFileExists("{$this->folder}/storage/installation/starts-service/{$mark}");
    }
}
