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
    public function test_the_port_is_off_until_requested_and_keeps_its_pin_across_rounds(): void
    {
        $docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($docker->stop(...));
        $docker->addExecutable('openssl', "#!/bin/sh\nexec /usr/bin/openssl \"\$@\"\n");
        $updates = $docker->home.'/updates';
        File::ensureDirectoryExists($updates);
        $script = base_path('tests/Fixtures/Install/machine-network-round.sh');
        $environment = ['RELEASE' => base_path()];

        $off = $docker->run($script, $environment);
        $this->assertSame(0, $off->exitCode, $off->errorOutput);
        $this->assertSame([], $docker->calls());

        File::put($updates.'/machine-network', "network\n");
        $started = $docker->run($script, $environment);
        $this->assertSame(0, $started->exitCode, $started->errorOutput);
        $reportFile = $updates.'/machine-network-report';
        $report = json_decode(File::get($reportFile), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Ada.local', $report['name']);
        $this->assertSame('192.168.10.2', $report['ip']);
        $this->assertStringStartsWith('sha256//', $report['pin']);

        $next = $docker->run($script, $environment);
        $this->assertSame(0, $next->exitCode, $next->errorOutput);
        $newReport = json_decode(File::get($reportFile), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($report['pin'], $newReport['pin']);

        File::put($updates.'/machine-network', "off\n");
        $stopped = $docker->run($script, $environment);
        $this->assertSame(0, $stopped->exitCode, $stopped->errorOutput);
        $this->assertFileDoesNotExist($reportFile);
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
        $docker->addExecutable('openssl', "#!/bin/sh\nexec /usr/bin/openssl \"\$@\"\n");
        File::ensureDirectoryExists($docker->home.'/updates');
        File::put($docker->home.'/updates/machine-network', "network\n");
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
}
