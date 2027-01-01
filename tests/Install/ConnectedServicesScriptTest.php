<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The step that gives containers an older version made the networks and mounts of the description of today.
 */
#[TestSubject('scripts/lib/connected-services.sh')]
final class ConnectedServicesScriptTest extends EngineTestCase
{
    private const array LOOK = ['compose', 'ps', '-q'];

    private const string WEB_ANEW = 'compose up -d --no-deps --force-recreate --timeout 2 --wait --wait-timeout 600 web';

    private const string POSTGRES_CONNECT = 'network connect --alias postgres journal_artifact-viewer journal-postgres-1';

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

    public function test_an_older_container_is_connected_and_the_front_door_made_anew(): void
    {
        $run = $this->connect([
            $this->container('web', ['default' => ['web']], []),
            $this->container('postgres', ['default' => ['postgres']], ['/var/lib/postgresql']),
            $this->container('signals', [], []),
        ]);

        $calls = $this->docker()->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains(self::POSTGRES_CONNECT, $calls);
        $this->assertContains(self::WEB_ANEW, $calls);
        $this->assertContains('compose up -d --no-deps --force-recreate signals', $calls);
        $this->assertSame([], preg_grep('/^network connect .*journal-web-1$/', $calls));
        $this->assertCount(1, preg_grep('/^inspect /', $calls));
    }

    public function test_a_front_door_that_lacks_only_networks_is_connected_while_it_runs(): void
    {
        $run = $this->connect([
            $this->container('web', ['default' => ['web']], ['/run/artifact-viewer']),
            $this->container('postgres', ['default' => ['postgres'], 'artifact-viewer' => []], ['/var/lib/postgresql']),
        ]);

        $calls = $this->docker()->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains(
            'network connect --alias tunnel-door --alias web journal_tunnel-egress journal-web-1',
            $calls,
        );
        $this->assertContains('network disconnect journal_artifact-viewer journal-postgres-1', $calls);
        $this->assertContains(self::POSTGRES_CONNECT, $calls);
        $this->assertSame([], preg_grep('/^compose up /', $calls));
    }

    public function test_containers_as_described_are_left_alone(): void
    {
        $run = $this->connect([
            $this->container(
                'web',
                ['default' => ['web'], 'tunnel-egress' => ['web', 'tunnel-door']],
                ['/run/artifact-viewer'],
            ),
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame([], preg_grep('/^(network|compose up) /', $this->docker()->calls()));
    }

    /**
     * Runs the step against the containers that run.
     *
     * @param  list<array<string, mixed>>  $containers
     */
    private function connect(array $containers): ShellRun
    {
        $this->docker = RecordedDocker::fromFiles([]);
        $docker = $this->docker;
        $folder = $docker->home.'/journal';
        $ids = array_column($containers, 'Id');

        File::ensureDirectoryExists("{$folder}/.docker/web");
        File::copyDirectory(dirname(__DIR__, 2).'/scripts', "{$folder}/scripts");
        File::put("{$folder}/.docker/web/Dockerfile", "FROM caddy:2.11\n");
        File::put("{$folder}/.docker/web/Caddyfile", ":54700\n");
        File::put("{$folder}/run.sh", <<<'SH'
            cd "$(dirname "$0")"
            . scripts/lib/rolling-release.sh
            . scripts/lib/connected-services.sh
            connect_running_services
            SH);

        $docker->respond(self::LOOK, implode("\n", $ids)."\n");
        $docker->respond(['inspect', ...$ids], json_encode($containers, JSON_THROW_ON_ERROR)."\n");
        $docker->respond(['compose', 'config', '--format', 'json'], json_encode($this->description())."\n");
        $docker->respond(['compose', 'exec', '-T', 'web', 'test', '-S', '/run/journal-caddy.sock']);
        $docker->respond(['network', 'connect', '@ANY@', '@ANY@', '@ANY@', '@ANY@']);
        $docker->respond(['network', 'connect', '@ANY@', '@ANY@', '@ANY@', '@ANY@', '@ANY@', '@ANY@']);
        $docker->respond(['network', 'disconnect', '@ANY@', '@ANY@']);
        $docker->respond(explode(' ', self::WEB_ANEW));
        $docker->respond(['compose', 'up', '-d', '--no-deps', '--force-recreate', 'signals']);
        $docker->respond([
            'compose', 'exec', '-T', '-e', 'JOURNAL_APP_HOST=app', 'web', 'caddy', 'reload', '--address',
            'unix//run/journal-caddy.sock', '--config', '-', '--adapter', 'caddyfile',
        ]);

        return $docker->run("{$folder}/run.sh");
    }

    /**
     * What Compose describes: the front door and the database on the networks of today.
     *
     * @return array<string, mixed>
     */
    private function description(): array
    {
        return [
            'networks' => [
                'default' => ['name' => 'journal_default'],
                'tunnel-egress' => ['name' => 'journal_tunnel-egress'],
                'artifact-viewer' => ['name' => 'journal_artifact-viewer'],
            ],
            'services' => [
                'web' => [
                    'networks' => ['default' => null, 'tunnel-egress' => ['aliases' => ['tunnel-door']]],
                    'volumes' => [['type' => 'volume', 'target' => '/run/artifact-viewer']],
                ],
                'postgres' => [
                    'networks' => ['default' => null, 'artifact-viewer' => null],
                    'volumes' => [['type' => 'volume', 'target' => '/var/lib/postgresql']],
                ],
                'signals' => ['network_mode' => 'service:web'],
            ],
        ];
    }

    /**
     * A running container as docker inspect gives it: the aliases on each network it joined and its mounts.
     *
     * @param  array<string, list<string>>  $networks
     * @param  list<string>  $mounts
     * @return array<string, mixed>
     */
    private function container(string $service, array $networks, array $mounts): array
    {
        $joined = [];

        foreach ($networks as $network => $aliases) {
            $joined["journal_{$network}"] = ['Aliases' => $aliases];
        }

        return [
            'Id' => "id-{$service}",
            'Name' => "/journal-{$service}-1",
            'State' => ['Running' => true],
            'Config' => ['Labels' => ['com.docker.compose.service' => $service]],
            'NetworkSettings' => ['Networks' => $joined],
            'Mounts' => array_map(static fn (string $mount) => ['Destination' => $mount], $mounts),
        ];
    }

    private function docker(): RecordedDocker
    {
        return $this->docker ?? throw new \LogicException('No world was made.');
    }
}
