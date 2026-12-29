<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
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

            if (! isset($health['test'])) {
                continue;
            }

            $this->assertNotContains('php', $health['test'], "The look at {$name} starts PHP.");

            $looks += 60 / (int) $health['interval'] * ($service['deploy']['replicas'] ?? $service['scale'] ?? 1);
        }

        $this->assertLessThanOrEqual(self::MOST_LOOKS, $looks);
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

        $environment = [...$this->environmentIn($folder), 'PATH' => "{$folder}/bin"];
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
        $this->assertEqualsCanonicalizing(['connections', 'web', 'machine-connect', 'queue'], array_keys($users));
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
            static fn (string $volume): bool => str_starts_with($volume, 'connections-keys:'),
        ));

        $this->assertEqualsCanonicalizing(['app', 'queue', 'connections'], array_keys($holders));
    }

    public function test_the_other_job_workers_hold_the_volumes_of_the_queue_but_those_secrets(): void
    {
        $services = $this->services();
        $shared = array_values(array_filter(
            $services['queue']['volumes'],
            static fn (string $volume): bool => ! str_starts_with($volume, 'connections-keys:'),
        ));

        foreach (['turns', 'images', 'copies', 'checks', 'signins'] as $worker) {
            $this->assertSame($shared, $services[$worker]['volumes'], $worker);
        }

        // The jobs of the tunnel run there, and only their switch may be written.
        $switch = './storage/installation/tunnel-switch:/app/storage/installation/tunnel-switch';
        $background = $services['background']['volumes'];

        $this->assertContains($switch, $background);
        $this->assertSame($shared, array_values(array_diff($background, [$switch])));
    }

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
