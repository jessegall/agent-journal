<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\MockDocker;
use Tests\Deprecated\TestCase;

#[OverTheWire]
final class WorkerHealthTest extends TestCase
{
    private MockDocker $docker;

    protected function setUp(): void
    {
        parent::setUp();

        $folder = sys_get_temp_dir().'/journal-health-'.bin2hex(random_bytes(6));
        File::makeDirectory($folder);
        $this->docker = new MockDocker($folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->docker->folder);

        parent::tearDown();
    }

    public function test_worker_health_requires_recent_progress(): void
    {
        $services = Yaml::parseFile(base_path('compose.yaml'))['services'];

        foreach (['queue', 'dispatcher', 'scheduler', 'ticker'] as $name) {
            $service = $services[$name];
            $heartbeat = $this->docker->folder.'/'.$name;
            $probe = array_slice($service['healthcheck']['test'], 1);
            $environment = ['JOURNAL_WORKER_HEARTBEAT' => $heartbeat];

            $this->assertSame('/tmp/journal-worker/heartbeat', $service['environment']['JOURNAL_WORKER_HEARTBEAT']);
            $this->assertFalse($this->runProbe($name, $probe, $environment));
            touch($heartbeat);
            $this->assertTrue($this->runProbe($name, $probe, $environment));
            touch($heartbeat, time() - 300);
            $this->assertFalse($this->runProbe($name, $probe, $environment));
            $this->assertTrue($this->docker->wasRequested('compose', 'exec', $name, '.docker/app/worker-health.php'));
        }
    }

    public function test_web_health_requires_a_response_from_the_front_door(): void
    {
        $services = Yaml::parseFile(base_path('compose.yaml'))['services'];
        $probe = array_slice($services['web']['healthcheck']['test'], 1);

        $this->assertFalse($this->runProbe('web', $probe, []));
        File::put($this->docker->folder.'/web-ready', '');
        $this->assertTrue($this->runProbe('web', $probe, []));
        $this->assertTrue($this->docker->wasRequested('compose', 'exec', 'web', 'http://127.0.0.1:54700/up'));
    }

    /**
     * @param  list<string>  $probe
     * @param  array<string, string>  $environment
     */
    private function runProbe(string $service, array $probe, array $environment): bool
    {
        $command = ['docker', 'compose', 'exec', '-T', $service, ...$probe];
        $environment = $this->docker->environment() + $environment;
        $run = new Process($command, base_path(), $environment);
        $run->run();

        return $run->isSuccessful();
    }
}
