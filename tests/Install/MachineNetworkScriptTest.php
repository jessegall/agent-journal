<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('scripts/lib/machine-network.sh')]
final class MachineNetworkScriptTest extends EngineTestCase
{
    use RunsOrbStack;

    public function test_the_port_is_off_until_requested_and_keeps_its_pin_across_rounds(): void
    {
        $docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($docker->stop(...));
        $this->openMachine($docker);
        $updates = $docker->home.'/updates';
        File::ensureDirectoryExists($docker->home.'/.update/requests');
        File::ensureDirectoryExists($updates);
        $script = base_path('tests/Fixtures/Install/machine-network-round.sh');
        $environment = ['RELEASE' => base_path()];

        $off = $docker->run($script, $environment);
        $this->assertSame(0, $off->exitCode, $off->errorOutput);
        $this->assertSame([], $docker->calls());

        File::put($docker->home.'/.update/requests/machine-network', "network\n");
        $started = $docker->run($script, $environment);
        $this->assertSame(0, $started->exitCode, $started->errorOutput);
        $reportFile = $updates.'/machine-network-report';
        $report = json_decode(File::get($reportFile), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Ada.local', $report['name']);
        $this->assertSame('192.168.10.2', $report['ip']);
        $this->assertSame("network\n", File::get($updates.'/network/machines'));
        $this->assertStringStartsWith('sha256//', $report['pin']);

        $next = $docker->run($script, $environment);
        $this->assertSame(0, $next->exitCode, $next->errorOutput);
        $newReport = json_decode(File::get($reportFile), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($report['pin'], $newReport['pin']);

        File::put($docker->home.'/.update/requests/machine-network', "off\n");
        $stopped = $docker->run($script, $environment);
        $this->assertSame(0, $stopped->exitCode, $stopped->errorOutput);
        $this->assertFileDoesNotExist($reportFile);
        $this->assertSame("off\n", File::get($updates.'/network/machines'));
        $this->assertSame([
            'compose up -d --no-deps --force-recreate machine-connect',
            'compose ps --status running -q machine-connect',
            'compose --profile machine-connect stop machine-connect',
        ], $docker->calls());
    }

    public function test_a_changed_caddyfile_alone_makes_the_door_anew(): void
    {
        $docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($docker->stop(...));
        $this->openMachine($docker);
        File::ensureDirectoryExists($docker->home.'/.update/requests');
        File::ensureDirectoryExists($docker->home.'/updates');
        File::put($docker->home.'/.update/requests/machine-network', "network\n");
        File::ensureDirectoryExists($docker->home.'/.docker/web');
        File::put($docker->home.'/.docker/web/ConnectCaddyfile', "old\n");
        $script = base_path('tests/Fixtures/Install/machine-network-round.sh');

        $first = $docker->run($script, ['RELEASE' => base_path()]);
        File::put($docker->home.'/.docker/web/ConnectCaddyfile', "new\n");
        $second = $docker->run($script, ['RELEASE' => base_path()]);

        $this->assertSame(0, $first->exitCode, $first->errorOutput);
        $this->assertSame(0, $second->exitCode, $second->errorOutput);
        $open = 'compose up -d --no-deps --force-recreate machine-connect';
        $this->assertSame([$open, $open], $docker->calls());
    }

    public function test_a_second_journal_on_the_machine_opens_the_next_port_and_keeps_it(): void
    {
        $docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($docker->stop(...));
        $this->openMachine($docker, takenPort: 54719);
        File::ensureDirectoryExists($docker->home.'/.update/requests');
        File::ensureDirectoryExists($docker->home.'/updates');
        File::put($docker->home.'/.update/requests/machine-network', "network\n");
        $script = base_path('tests/Fixtures/Install/machine-network-round.sh');

        $first = $docker->run($script, ['RELEASE' => base_path()]);
        $this->assertSame(0, $first->exitCode, $first->errorOutput);
        $this->assertSame(54720, $this->reportedPort($docker));

        // The first journal went, and its port with it; machines still know this one by its own.
        $this->openMachine($docker);
        $docker->run($script, ['RELEASE' => base_path()]);

        $this->assertSame(54720, $this->reportedPort($docker));
    }

    public function test_a_door_that_was_open_before_there_were_several_ports_keeps_the_first(): void
    {
        $docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($docker->stop(...));
        $this->openMachine($docker, takenPort: 54719);
        File::ensureDirectoryExists($docker->home.'/.update/requests');
        File::ensureDirectoryExists($docker->home.'/updates');
        File::put($docker->home.'/.update/requests/machine-network', "network\n");
        File::put($docker->home.'/updates/machine-network-bound', "192.168.10.2 1234\n");

        $round = $docker->run(base_path('tests/Fixtures/Install/machine-network-round.sh'), ['RELEASE' => base_path()]);

        $this->assertSame(0, $round->exitCode, $round->errorOutput);
        $this->assertSame(54719, $this->reportedPort($docker));
    }

    public function test_an_open_door_closes_on_an_older_orbstack_and_opens_at_its_port_after_the_update(): void
    {
        $docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($docker->stop(...));
        $this->openMachine($docker);
        File::ensureDirectoryExists($docker->home.'/.update/requests');
        File::ensureDirectoryExists($docker->home.'/updates');
        File::put($docker->home.'/.update/requests/machine-network', "network\n");
        $script = base_path('tests/Fixtures/Install/machine-network-round.sh');

        $docker->run($script, ['RELEASE' => base_path()]);
        $this->runOrbStack($docker, '2.2.5');
        $closed = $docker->run($script, ['RELEASE' => base_path()]);
        $docker->run($script, ['RELEASE' => base_path()]);

        $this->assertSame(0, $closed->exitCode, $closed->errorOutput);
        $this->assertFileExists($docker->home.'/updates/machine-network-closed');
        $this->assertFileDoesNotExist($docker->home.'/updates/machine-network-report');

        $this->runOrbStack($docker, '2.3.0');
        $docker->run($script, ['RELEASE' => base_path()]);

        $open = 'compose up -d --no-deps --force-recreate machine-connect';
        $doors = array_filter($docker->calls(), str_starts_with(?, 'compose'));
        $this->assertSame(
            [$open, 'compose --profile machine-connect stop machine-connect', $open],
            array_values($doors),
        );
        $this->assertFileDoesNotExist($docker->home.'/updates/machine-network-closed');
        $this->assertSame(54719, $this->reportedPort($docker));
    }

    /**
     * Gives the machine its programs, with something that listens on the port.
     */
    private function openMachine(RecordedDocker $docker, int $takenPort = 0): void
    {
        $docker->addExecutable('openssl', "#!/bin/sh\nexec /usr/bin/openssl \"\$@\"\n");
        $docker->addExecutable('curl', "#!/bin/sh\ncase \"\$*\" in *:{$takenPort}) exit 0 ;; esac\nexit 7\n");
    }

    /**
     * The port the host says machines connect to.
     */
    private function reportedPort(RecordedDocker $docker): int
    {
        $report = File::json($docker->home.'/updates/machine-network-report');

        return $report['port'];
    }
}
