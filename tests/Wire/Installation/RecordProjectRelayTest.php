<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\TestCase;

/**
 * scripts/record-project-relay.py answers each question the installer asks while a recording connects its scratch
 * folder: it connects the folder and keeps the folder's agents to the recorded terminal, never to Docker.
 */
#[OverTheWire]
final class RecordProjectRelayTest extends TestCase
{
    private const string INSTALLER = 'tests/Fixtures/Installation/asking-installer.sh';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/record-relay-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_folder_is_connected_and_its_agents_stay_on_the_recorded_terminal(): void
    {
        $connect = new Process(
            ['python3', base_path('scripts/record-project-relay.py'), 'connect', $this->folder, base_path(self::INSTALLER)],
            base_path(),
        );
        $connect->setInput("invitation-code\n");
        $connect->setTimeout(30);
        $connect->run();

        $this->assertSame(0, $connect->getExitCode(), $connect->getErrorOutput());
        $this->assertSame(['yes', 'no'], File::lines("{$this->folder}/answers.txt")->filter()->values()->all());
    }
}
