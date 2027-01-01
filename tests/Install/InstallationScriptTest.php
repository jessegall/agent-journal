<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/installation.sh')]
final class InstallationScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-installation-'.getmypid();

        File::ensureDirectoryExists("{$this->folder}/bin");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[TestWith(['echo 01jinstallation', "DB_DATABASE=journal\nJOURNAL_INSTALLATION=01jinstallation\n"], 'asked')]
    #[TestWith(['exit 1', "DB_DATABASE=journal\n"], 'a database that cannot be asked')]
    #[TestWith(['echo "no such table"', "DB_DATABASE=journal\n"], 'an answer that is no id')]
    public function test_the_settings_keep_the_id_the_database_gives(string $database, string $settings): void
    {
        File::put("{$this->folder}/.env", "DB_DATABASE=journal\n");
        File::put("{$this->folder}/bin/docker", "#!/bin/sh\n{$database}\n");
        File::chmod("{$this->folder}/bin/docker", 0o755);

        $libraries = base_path('scripts/lib');
        $script = ". {$libraries}/settings.sh; . {$libraries}/installation.sh; keep_installation_id";
        $process = new Process(['sh', '-c', $script], $this->folder, ['PATH' => "{$this->folder}/bin:".getenv('PATH')]);

        $process->mustRun();

        $this->assertSame($settings, File::get("{$this->folder}/.env"));
    }
}
