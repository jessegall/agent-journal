<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The journal command's client on a machine without jq, run for real in a shell: the jq the installer brought is kept
 * beside the client, and the journal command finds it there.
 */
#[TestSubject('installer/lib/client.sh')]
final class ClientScriptTest extends EngineTestCase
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

    public function test_the_jq_the_installer_brought_is_kept_beside_the_client(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'keep');

        $kept = "{$docker->home}/.local/share/journal/bin/jq";

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileExists($kept);
        $this->assertTrue(is_executable($kept));
    }

    public function test_the_journal_command_finds_the_kept_jq_on_a_machine_without_one(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'run');

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame("{$docker->home}/.local/share/journal/bin/jq", trim($run->output));
    }

    public function test_a_journal_named_with_server_starts_in_a_folder_linked_to_two(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'named');

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('second', trim($run->output));
    }

    public function test_a_folder_linked_to_two_journals_starts_none_without_a_terminal_to_choose_on(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'unnamed');

        $this->assertSame(1, $run->exitCode);
        $this->assertSame('', trim($run->output));
    }

    public function test_old_clients_go_but_the_newest_three_the_current_one_and_one_that_runs(): void
    {
        $run = $this->step($this->world(), 'clear');

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $this->assertSame([
            '.'.sprintf('%040d', 8).'.abcdefgh',
            ...array_map(static fn (int $number): string => sprintf('%040d', $number), [1, 2, 4, 5, 6]),
            'worktrees',
        ], explode("\n", trim($run->output)));
    }

    public function test_the_command_of_version_4_is_renewed_and_goes_on_for_its_own_projects(): void
    {
        $run = $this->step($this->world(), 'renew');

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame("version 4: claude\nversion 6: claude", trim($run->output));
    }

    /**
     * Runs one client step in the world.
     */
    private function step(RecordedDocker $docker, string $step): ShellRun
    {
        return $docker->run(dirname(__DIR__).'/Fixtures/Install/client-steps.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => $step,
        ]);
    }

    /**
     * A shell world without jq, as on a bare machine.
     */
    private function world(): RecordedDocker
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->removeTool('jq');

        return $this->docker;
    }
}
