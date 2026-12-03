<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * The one line that turns on updates, run for real against a mock Docker in an installation folder: it names the
 * folder and the branch in .env and starts the updater, and refuses a folder that is no installation.
 */
#[TimeLimit(seconds: 30, reason: 'Each test runs the real script, which starts a few small programs.')]
#[OverTheWire]
final class EnableUpdatesTest extends TestCase
{
    private const string UPDATER_START = '--profile updater up -d --build updater';

    private string $scratch;

    private MockDocker $docker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scratch = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(6));
        File::makeDirectory("{$this->scratch}/mock", 0o755, true);
        File::makeDirectory("{$this->scratch}/installation");
        $this->docker = new MockDocker("{$this->scratch}/mock");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->scratch);

        parent::tearDown();
    }

    public function test_an_installation_names_its_folder_and_branch_and_starts_the_updater(): void
    {
        File::copy(base_path('.env.example'), "{$this->installation()}/.env");
        File::put("{$this->installation()}/compose.yaml", '');
        File::copyDirectory(base_path('scripts/lib'), "{$this->installation()}/scripts/lib");

        $enable = $this->enable();

        $this->assertTrue($enable->isSuccessful(), $enable->getErrorOutput());
        $settings = (string) file_get_contents("{$this->installation()}/.env");
        $this->assertStringContainsString("JOURNAL_ROOT={$this->installation()}", $settings);
        $this->assertStringContainsString('JOURNAL_BRANCH=version-6', $settings);
        $this->assertStringContainsString(self::UPDATER_START, $this->calls());
    }

    public function test_a_folder_that_is_no_installation_is_refused(): void
    {
        $enable = $this->enable();

        $this->assertFalse($enable->isSuccessful());
        $this->assertStringNotContainsString(self::UPDATER_START, $this->calls());
    }

    private function enable(): Process
    {
        $enable = new Process(['sh', base_path('enable-updates.sh')], $this->installation(), $this->docker->environment());
        $enable->run();

        return $enable;
    }

    private function installation(): string
    {
        return "{$this->scratch}/installation";
    }

    private function calls(): string
    {
        return (string) @file_get_contents("{$this->scratch}/mock/calls.log");
    }
}
