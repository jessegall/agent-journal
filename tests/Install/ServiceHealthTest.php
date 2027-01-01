<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Queue\Enums\WorkerLine;
use Domain\Demos\Jobs\RemoveDemoFiles;
use Domain\Demos\Jobs\StartDemoRun;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;
use Tests\Drivers\RunsAgentScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * How much work it is to know that the containers of the journal are well. Each look starts a program in its container,
 * for as long as the journal runs.
 */
#[TestSubject('compose.yaml')]
final class ServiceHealthTest extends EngineTestCase
{
    use RunsAgentScripts;

    /**
     * The most looks a minute over all containers together: a number that only gets smaller.
     */
    private const int MOST_LOOKS = 45;

    public function test_the_containers_are_looked_at_twice_a_minute_and_no_look_starts_php(): void
    {
        $looks = 0;

        foreach ($this->services() as $name => $service) {
            $health = $service['healthcheck'] ?? [];

            // One with a profile runs only where somebody asked for it.
            if (! isset($health['test']) || isset($service['profiles'])) {
                continue;
            }

            $this->assertNotContains('php', $health['test'], "The look at {$name} starts PHP.");

            $looks += 60 / (int) $health['interval'] * ($service['deploy']['replicas'] ?? $service['scale'] ?? 1);
        }

        $this->assertLessThanOrEqual(self::MOST_LOOKS, $looks);
    }

    public function test_each_line_of_jobs_has_one_service_that_works_on_it(): void
    {
        $lines = [];

        foreach ($this->services() as $service) {
            $command = (array) ($service['command'] ?? []);

            if (in_array('.docker/app/watch-line.php', $command, true)) {
                $lines = [...$lines, ...array_filter(array_map(WorkerLine::tryFrom(...), $command))];
            }
        }

        $this->assertEqualsCanonicalizing(WorkerLine::cases(), $lines);
    }

    public function test_the_service_that_starts_and_removes_a_demo_sees_the_folders_it_works_in(): void
    {
        foreach ([new StartDemoRun('demo', 1), new RemoveDemoFiles('demo', 1)] as $job) {
            $mounted = $this->foldersOfLine($job->connection);

            foreach ([config('demos.sockets_folder'), config('demos.sources_folder')] as $needed) {
                $isSeen = array_any($mounted, static fn (string $folder): bool => str_starts_with("{$needed}/", "{$folder}/"));

                $this->assertTrue($isSeen, "The service of the line {$job->connection} does not see {$needed}.");
            }
        }
    }

    public function test_the_proxy_of_demos_mounts_the_folder_of_their_sockets_alone_and_cannot_write_it(): void
    {
        $sockets = config('demos.sockets_folder');

        $this->assertSame(
            [
                [
                    'type' => 'volume',
                    'source' => 'driver-stdio-data',
                    'target' => $sockets,
                    'read_only' => true,
                    'volume' => ['subpath' => basename($sockets)],
                ],
            ],
            $this->services()['demos']['volumes'],
        );

        $this->assertContains('driver-stdio-data:'.dirname($sockets), $this->services()['agent-docker']['volumes']);
    }

    /**
     * Where the volumes of the service that works on the line are mounted.
     *
     * @return list<string>
     */
    private function foldersOfLine(string $line): array
    {
        foreach ($this->services() as $service) {
            $command = (array) ($service['command'] ?? []);

            if (in_array('.docker/app/watch-line.php', $command, true) && in_array($line, $command, true)) {
                $volumes = array_filter($service['volumes'], is_string(?));

                return array_values(array_map(static fn (string $volume): string => explode(':', Str::after($volume, '}'))[1], $volumes));
            }
        }

        return [];
    }

    public function test_a_container_that_starts_is_looked_at_as_quickly_as_before(): void
    {
        foreach ($this->services() as $name => $service) {
            $health = $service['healthcheck'] ?? [];

            if (($health['interval'] ?? null) === '30s') {
                $this->assertLessThanOrEqual(10, (int) $health['start_interval'], "{$name} is waited for too long.");
            }
        }
    }

    public function test_no_compose_command_fails_on_the_connection_service_with_an_image_from_before_it(): void
    {
        $command = $this->services()['connections']['command'];
        $folder = $this->scriptFolder();

        $this->writeProgram($folder, 'sleep', 'echo waits');

        $environment = [
            ...$this->environmentIn($folder),
            'PATH' => "{$folder}/bin",
        ];

        $before = Process::env($environment)->run(['/bin/sh', ...array_slice($command, 1)]);

        $this->writeProgram($folder, 'connections', 'echo runs');

        $after = Process::env($environment)->run(['/bin/sh', ...array_slice($command, 1)]);

        $this->assertSame('sh', $command[0]);
        $this->assertSame("waits\n", $before->output());
        $this->assertSame("runs\n", $after->output());
    }

    public function test_the_connection_service_has_no_way_out_no_port_and_no_right_of_the_system(): void
    {
        $compose = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS);
        $service = $compose['services']['connections'];

        $users = array_filter(
            $compose['services'],
            static fn (array $other): bool => array_key_exists('connections', (array) ($other['networks'] ?? []))
                || in_array('connections', (array) ($other['networks'] ?? []), true),
        );

        $this->assertTrue($compose['networks']['connections']['internal']);
        $this->assertEqualsCanonicalizing(['connections', 'web', 'machine-connect', 'queue', 'long'], array_keys($users));
        $this->assertArrayNotHasKey('ports', $service);
        $this->assertArrayNotHasKey('env_file', $service);
        $this->assertArrayNotHasKey('APP_KEY', $service['environment']);
        $this->assertTrue($service['read_only']);
        $this->assertSame(['ALL'], $service['cap_drop']);
        $this->assertContains('connections-keys:/run/connections:ro', $service['volumes']);
    }

    public function test_the_secrets_of_the_connections_reach_only_who_asks_or_answers_the_service(): void
    {
        $holders = array_filter($this->services(), static fn (array $service): bool => array_any(
            $service['volumes'] ?? [],
            static fn (string|array $volume): bool => is_string($volume) && str_starts_with($volume, 'connections-keys:'),
        ));

        $this->assertEqualsCanonicalizing(['app', 'queue', 'long', 'connections'], array_keys($holders));
    }

    public function test_the_viewer_and_the_guests_program_share_a_network_with_the_primary_database_alone(): void
    {
        $compose = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS);
        $services = $compose['services'];
        $viewer = $services['artifact-viewer'];

        $members = array_filter(
            $services,
            static fn (array $service): bool => array_key_exists('artifact-viewer', (array) ($service['networks'] ?? []))
                || in_array('artifact-viewer', (array) ($service['networks'] ?? []), true),
        );

        $this->assertTrue($compose['networks']['artifact-viewer']['internal']);
        $this->assertEqualsCanonicalizing(['artifact-viewer', 'guest-chat', 'postgres'], array_keys($members));
        $this->assertSame(['artifact-viewer'], $viewer['networks']);
        $this->assertSame(['artifact_viewer_password'], $viewer['secrets']);
        $this->assertSame(1, $viewer['cpus']);
        $this->assertSame('512m', $viewer['mem_limit']);
        $this->assertTrue($viewer['read_only']);
        $this->assertArrayNotHasKey('ports', $viewer);
        $this->assertArrayNotHasKey('env_file', $viewer);

        $this->assertSame([
            'artifact-releases-data:/srv/journal/artifact-releases:ro',
            'shared-copies-data:/srv/journal/shared-copies:ro',
            'artifact-viewer-socket:/run/artifact-viewer',
            'artifact-viewer-counters:/data',
        ], $viewer['volumes']);

        $this->assertContains('artifact-viewer-socket:/run/artifact-viewer:ro', $services['web']['volumes']);
    }

    public function test_the_other_job_workers_hold_the_volumes_of_the_queue_but_those_secrets(): void
    {
        $services = $this->services();

        $shared = array_values(array_filter(
            $services['queue']['volumes'],
            static fn (string $volume): bool => ! str_starts_with($volume, 'connections-keys:'),
        ));

        foreach (['turns', 'images', 'copies', 'signins'] as $worker) {
            $this->assertSame($shared, $services[$worker]['volumes'], $worker);
        }

        // The checks take the screenshots, so they alone of these hold the folder of a run.
        $this->assertSame([...$shared, 'artifact-work-data:/srv/journal/artifact-work'], $services['checks']['volumes']);

        $switch = './storage/installation/tunnel-switch:/app/storage/installation/tunnel-switch';
        $control = 'tunnel-control:/run/journal-tunnel:ro';
        $background = $services['background']['volumes'];

        $this->assertContains($switch, $background);
        $this->assertContains($control, $background);
        $this->assertSame($shared, array_values(array_diff($background, [$switch, $control])));
    }

    public function test_the_tunnel_has_a_capped_service_with_only_a_control_socket_and_a_web_network(): void
    {
        $services = $this->services();
        $tunnel = $services['tunnel'];

        $peers = array_filter($services, static function (array $service): bool {
            $networks = $service['networks'] ?? [];

            return array_key_exists('tunnel-egress', $networks) || in_array('tunnel-egress', $networks, true);
        });

        $this->assertEqualsCanonicalizing(['web', 'tunnel'], array_keys($peers));
        $this->assertSame(['tunnel-egress'], $tunnel['networks']);
        $this->assertSame(['tunnel-control:/run/journal-tunnel'], $tunnel['volumes']);
        $this->assertSame(1, $tunnel['cpus']);
        $this->assertSame('256m', $tunnel['mem_limit']);
        $this->assertSame('256m', $tunnel['memswap_limit']);
        $this->assertTrue($tunnel['read_only']);
        $this->assertSame(['ALL'], $tunnel['cap_drop']);
        $this->assertArrayNotHasKey('ports', $tunnel);
        $this->assertArrayNotHasKey('env_file', $tunnel);
    }

    /**
     * @param  string  $folder
     * @param  string  $name
     * @param  string  $line
     * @return void
     */
    private function writeProgram(string $folder, string $name, string $line): void
    {
        File::put("{$folder}/bin/{$name}", "#!/bin/sh\n{$line}\n");

        File::chmod("{$folder}/bin/{$name}", 0755);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function services(): array
    {
        $compose = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS);

        return $compose['services'];
    }
}
