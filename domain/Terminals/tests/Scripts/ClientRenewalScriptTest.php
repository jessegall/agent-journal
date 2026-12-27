<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

/**
 * The journal command renews its own files when the journal runs a newer commit, and keeps the running ones when it
 * does not or when the newer ones cannot be downloaded.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/client-update.sh')]
final class ClientRenewalScriptTest extends EngineTestCase
{
    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_a_newer_commit_is_installed_and_its_launcher_runs_with_the_same_arguments(): void
    {
        $home = $this->runFixture('newer');

        $this->assertSame($this->written($home, 'new-commit'), $this->written($home, 'data/journal/current'));
        $this->assertSame(
            "{$home}/data/journal/".$this->written($home, 'new-commit').' one two',
            $this->written($home, 'ran'),
        );
        $this->assertFileDoesNotExist("{$home}/continued");
        $this->assertFileEquals(
            base_path('domain/Terminals/resources/terminal/run-newest.sh'),
            "{$home}/data/journal/run-newest.sh",
        );
    }

    #[TestWith(['older'])]
    #[TestWith(['other_branch'])]
    public function test_a_commit_that_is_no_newer_one_of_the_branch_changes_nothing(string $step): void
    {
        $home = $this->runFixture($step);

        $this->assertClientKept($home);
        $this->assertFileDoesNotExist("{$home}/asked");
        $this->assertNotSame('', $this->written($home, 'stderr'));
    }

    public function test_a_no_keeps_the_running_client_and_the_next_start_asks_again(): void
    {
        $home = $this->runFixture('declined');

        $this->assertClientKept($home);
        $this->assertSame("asked\nasked", $this->written($home, 'asked'));
    }

    public function test_nothing_is_renewed_without_a_terminal_to_ask_in(): void
    {
        $home = $this->runFixture('without_terminal');

        $this->assertClientKept($home);
    }

    public function test_the_same_commit_downloads_nothing(): void
    {
        $home = $this->runFixture('same');

        $this->assertSame($this->written($home, 'old-commit'), $this->written($home, 'data/journal/current'));
        $this->assertSame('http://127.0.0.1:1/terminal/client', $this->written($home, 'curl-calls'));
        $this->assertFileExists("{$home}/continued");
    }

    public function test_a_failed_download_keeps_the_running_client(): void
    {
        $home = $this->runFixture('failed');

        $this->assertSame($this->written($home, 'old-commit'), $this->written($home, 'data/journal/current'));
        $this->assertFileDoesNotExist("{$home}/ran");
        $this->assertFileExists("{$home}/continued");
        $this->assertNotSame('', $this->written($home, 'stderr'));
    }

    /**
     * Asserts that the machine still runs the client it had, and downloaded no release.
     */
    private function assertClientKept(string $home): void
    {
        $this->assertSame($this->written($home, 'old-commit'), $this->written($home, 'data/journal/current'));
        $this->assertStringNotContainsString('/archive/', $this->written($home, 'curl-calls'));
        $this->assertFileDoesNotExist("{$home}/ran");
        $this->assertFileExists("{$home}/continued");
    }

    /**
     * Runs the fixture's step and gives the home folder it wrote its files in.
     */
    private function runFixture(string $step): string
    {
        $this->docker = RecordedDocker::missing();

        foreach (['find', 'git'] as $tool) {
            $this->docker->addExecutable($tool, "#!/bin/sh\nexec /usr/bin/{$tool} \"\$@\"\n");
        }

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/client-renewal.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'STEP' => $step,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * What the file holds, without its last line break.
     */
    private function written(string $home, string $name): string
    {
        return trim((string) file_get_contents("{$home}/{$name}"));
    }
}
