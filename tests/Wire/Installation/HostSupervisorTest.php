<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockHostSupervisor;
use Tests\Support\Installation\MockInstallation;
use Tests\TestCase;

#[OverTheWire]
final class HostSupervisorTest extends TestCase
{
    private MockInstallation $installation;

    private MockHostSupervisor $host;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
        $this->host = $this->installation->supervisor();
    }

    protected function tearDown(): void
    {
        $this->host->remove();
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_systemd_registers_the_private_runner_and_restarts_a_failed_unit(): void
    {
        $this->host->useManager('systemctl');
        $runner = $this->host->launch();

        try {
            $unit = 'journal-supervisor-'.MockHostSupervisor::ID.'.service';
            $uid = (string) posix_geteuid();
            $this->assertTrue($this->host->register('systemd')->isSuccessful());
            $this->assertTrue($this->host->register('systemd')->isSuccessful());
            $start = [$uid, '--user', 'enable', '--now', $unit];
            $calls = $this->host->managerCalls('systemctl');
            $starts = array_filter($calls, fn (array $call) => $call === $start);
            $this->assertCount(1, $starts);
            $this->assertContains([$uid, 'show-user', $uid, '--property=Linger', '--value'], $this->host->managerCalls('loginctl'));

            $this->host->setMockFile('systemd-inactive');
            $this->assertTrue($this->host->register('systemd')->isSuccessful());
            $calls = $this->host->managerCalls('systemctl');
            $starts = array_filter($calls, fn (array $call) => $call === $start);
            $this->assertCount(2, $starts);

            $path = $this->host->home.'/.config/systemd/user/'.$unit;
            $this->assertSame(0600, fileperms($path) & 0777);
            $reservation = str_replace(['"', '$', '%'], ['\\"', '$$', '%%'], $this->host->reservation);
            $line = "ExecStart=\"{$this->host->generation}/run.sh\" \"{$reservation}\"";
            $unitLines = File::lines($path)->all();
            $this->assertContains($line, $unitLines);
            $this->assertContains('Restart=on-failure', $unitLines);
        } finally {
            $runner->stop();
        }
    }

    public function test_launchd_registers_literal_arguments_and_refuses_a_mismatched_label(): void
    {
        $this->host->useManager('launchctl');
        $runner = $this->host->launch();

        try {
            $label = 'org.agent-journal.supervisor.'.MockHostSupervisor::ID;
            $domain = 'gui/'.posix_geteuid();
            $path = $this->host->home.'/Library/LaunchAgents/'.$label.'.plist';
            $this->assertTrue($this->host->register('launchd')->isSuccessful());
            $this->assertTrue($this->host->register('launchd')->isSuccessful());
            $calls = $this->host->managerCalls('launchctl');
            $registration = [(string) posix_geteuid(), 'bootstrap', $domain, $path];
            $this->assertCount(1, array_filter($calls, fn (array $call) => $call === $registration));

            $definition = File::get($path);
            $this->assertStringContainsString('<key>KeepAlive</key>', $definition);
            $this->assertStringContainsString('<key>SuccessfulExit</key><false/>', $definition);
            $reservation = htmlspecialchars($this->host->reservation, ENT_XML1 | ENT_QUOTES);
            $this->assertStringContainsString("<string>{$reservation}</string>", $definition);
            $this->assertStringContainsString("<string>{$this->host->generation}/run.sh</string>", $definition);
            $this->assertSame(0600, fileperms($path) & 0777);

            $this->host->setMockFile('launchd-mismatch');
            $this->assertSame(78, $this->host->register('launchd')->getExitCode());
        } finally {
            $runner->stop();
        }
    }

    public function test_unavailable_managers_and_missing_linger_refuse_registration(): void
    {
        $this->host->useManager('systemctl');
        $this->host->setMockFile('systemd-unavailable');
        $this->assertSame(78, $this->host->register('systemd')->getExitCode());
        $this->assertSame('1', $this->host->managerStatuses('systemctl'));
        $this->host->setMockFile('linger-disabled');
        $this->assertSame(78, $this->host->register('systemd')->getExitCode());

        $this->host->useManager('launchctl');
        $this->host->setMockFile('launchd-unavailable');
        $this->assertSame(78, $this->host->register('launchd')->getExitCode());
        $this->assertSame('1', $this->host->managerStatuses('launchctl'));
    }

    public function test_foreground_uses_the_same_writer_and_refuses_an_adopting_instance(): void
    {
        $this->host->stage('adopting');
        $this->assertSame(78, $this->host->run()->getExitCode());
        $this->host->stage('ready');

        $runner = $this->host->launch();
        try {
            $this->assertSame('dormant', $this->host->reading('status'));
            $this->assertSame(75, $this->host->run()->getExitCode());
            $this->assertDirectoryExists($this->host->reservation.'/writer');
        } finally {
            $runner->stop();
        }
        $this->assertDirectoryDoesNotExist($this->host->reservation.'/writer');
    }

    public function test_an_unavailable_engine_keeps_the_writer_without_publishing_a_heartbeat(): void
    {
        $this->host->setMockFile('engine-down');
        $runner = $this->host->launch();

        try {
            $this->assertSame('waiting-for-engine', $this->host->reading('status'));
            $this->assertSame(75, $this->host->run()->getExitCode());
            $this->assertTrue($this->installation->docker->wasRequested('--host', 'unix:///run/mock/docker.sock', 'info'));
        } finally {
            $runner->stop();
        }
    }
}
