<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Illuminate\Support\Facades\File;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\MockHostSupervisor;
use Tests\Deprecated\Support\Installation\MockInstallation;
use Tests\Deprecated\TestCase;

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
        $this->host->useInitSystem('systemctl');
        $runner = $this->host->start();

        try {
            $unit = 'journal-supervisor-'.MockHostSupervisor::ID.'.service';
            $uid = (string) posix_geteuid();
            $first = $this->host->register('systemd');
            $this->assertTrue($first->isSuccessful(), $first->getOutput().$first->getErrorOutput());
            $again = $this->host->register('systemd');
            $this->assertTrue($again->isSuccessful(), $again->getOutput().$again->getErrorOutput());
            $start = [$uid, '--user', 'enable', '--now', $unit];
            $calls = $this->host->initSystemCalls('systemctl');
            $starts = array_filter($calls, fn (array $call) => $call === $start);
            $this->assertCount(1, $starts);
            $this->assertContains([$uid, 'show-user', $uid, '--property=Linger', '--value'], $this->host->initSystemCalls('loginctl'));

            $this->host->setMockFile('systemd-inactive');
            $this->assertTrue($this->host->register('systemd')->isSuccessful());
            $calls = $this->host->initSystemCalls('systemctl');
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
        $this->host->useInitSystem('launchctl');
        $runner = $this->host->start();

        try {
            $label = 'org.agent-journal.supervisor.'.MockHostSupervisor::ID;
            $domain = 'gui/'.posix_geteuid();
            $path = $this->host->home.'/Library/LaunchAgents/'.$label.'.plist';
            $this->assertTrue($this->host->register('launchd')->isSuccessful());
            $this->assertTrue($this->host->register('launchd')->isSuccessful());
            $calls = $this->host->initSystemCalls('launchctl');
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

    public function test_unavailable_init_systems_and_missing_linger_refuse_registration(): void
    {
        $this->host->useInitSystem('systemctl');
        $this->host->setMockFile('systemd-unavailable');
        $this->assertSame(78, $this->host->register('systemd')->getExitCode());
        $this->assertSame('1', $this->host->initSystemStatus('systemctl'));
        $this->host->setMockFile('linger-disabled');
        $this->assertSame(78, $this->host->register('systemd')->getExitCode());

        $this->host->useInitSystem('launchctl');
        $this->host->setMockFile('launchd-unavailable');
        $this->assertSame(78, $this->host->register('launchd')->getExitCode());
        $this->assertSame('1', $this->host->initSystemStatus('launchctl'));
    }

    public function test_foreground_uses_the_same_writer_and_refuses_an_adopting_instance(): void
    {
        $this->host->stage('adopting');
        $this->assertSame(78, $this->host->run()->getExitCode());
        $this->host->stage('ready');

        $runner = $this->host->start();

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
        $runner = $this->host->start();

        try {
            $this->assertSame('waiting-for-engine', $this->host->reading('status'));
            $this->assertSame(75, $this->host->run()->getExitCode());
            $this->assertTrue($this->installation->docker->wasRequested('--host', 'unix:///run/mock/docker.sock', 'info'));
        } finally {
            $runner->stop();
        }
    }
}
