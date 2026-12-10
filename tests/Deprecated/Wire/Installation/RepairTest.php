<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Illuminate\Support\Facades\File;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\HostSupervisorTestCase;

#[OverTheWire]
final class RepairTest extends HostSupervisorTestCase
{
    public function test_it_starts_the_enrolled_app_by_id_and_leaves_credentials_stopped(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec', 'credentials' => 'credentials-spec']);
        $this->container('app', self::APP, 'app-spec', 'exited');
        $this->container('credentials', self::CREDENTIALS, 'credentials-spec', 'exited');
        $this->runPass();

        $this->assertSame('reconciled', $this->host->reading('status'));
        $this->assertTrue($this->installation->docker->wasRequested('start', self::APP));
        $this->assertFalse($this->installation->docker->wasRequested('start', self::CREDENTIALS));
        $this->assertSame(['credential-service', 'exited'], explode("\n", $this->host->reading('fault-credentials')));
    }

    public function test_it_bounds_health_recovery_by_container_identity(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'unhealthy');
        $this->host->setMockFile('container-'.self::APP.'-unhealthy');
        $this->runPass();

        $this->assertSame(['ordinary-service', 'unresolved'], explode("\n", $this->host->reading('fault-app')));
        $this->assertSame('1', $this->host->reading('restart-app'));
        $this->assertTrue($this->installation->docker->wasRequested('restart', self::APP));
    }

    public function test_a_malformed_inventory_preserves_the_last_complete_supervisor_observation(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $this->host->observeIn($this->host->home);
        $running = [['Service' => 'app', 'State' => 'running', 'Health' => 'healthy', 'ExitCode' => 0]];
        $this->host->setMockFile('runtime-container-list', json_encode($running, JSON_THROW_ON_ERROR));
        $this->runPass();

        $path = $this->host->home.'/faults.json';
        $observation = File::get($path);
        $this->assertSame('healthy', File::json($path)['services'][0]['state']);

        $this->host->setMockFile('runtime-container-list', '{');
        $this->runPass();

        $this->assertSame($observation, File::get($path));
        $this->assertSame('unavailable', $this->host->reading('observation-status'));
    }
}
