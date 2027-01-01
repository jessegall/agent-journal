<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Symfony\Component;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the viewer of shared artifacts in a cluster: who may reach it, and what it is given.
 */
#[TestSubject('installer/helm/journal/templates/viewer.yaml')]
final class ClusterViewerTest extends EngineTestCase
{
    private const string CHART = 'installer/helm/journal/';

    private string $folder;

    /**
     * @var list<Component\Process\Process>
     */
    private array $doors = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/viewer-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->doors as $door) {
            $door->stop();
        }

        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_front_door_alone_reaches_the_viewers_socket(): void
    {
        $script = '. "$1/installer/lib/cluster.sh"; make_viewer_certificates "$2"';

        Process::run(['/bin/sh', '-c', $script, 'keys', base_path(), $this->folder])->throw();

        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $port = Str::afterLast((string) stream_socket_get_name($listener, false), ':');

        fclose($listener);

        $viewer = stream_socket_server("unix://{$this->folder}/viewer.sock");

        $this->assertIsResource($viewer);

        $guests = stream_socket_server('tcp://127.0.0.1:0');
        $guestPort = Str::afterLast((string) stream_socket_get_name($guests, false), ':');

        fclose($guests);

        $this->startDoor('ViewerDoorCaddyfile', [
            'VIEWER_DOOR_PORT' => $port,
            'GUEST_DOOR_PORT' => $guestPort,
            'GUEST_SOCKET' => "unix/{$this->folder}/guest.sock",
            'VIEWER_KEYS' => $this->folder,
            'VIEWER_SOCKET' => "unix/{$this->folder}/viewer.sock",
        ]);

        $this->startDoor('ViewerLinkCaddyfile', [
            'VIEWER_KEYS' => $this->folder,
            'VIEWER_SOCKET' => "unix/{$this->folder}/link.sock|0666",
            'VIEWER_DOOR' => "https://127.0.0.1:{$port}",
            'GUEST_SOCKET' => "unix/{$this->folder}/guest-link.sock|0666",
            'GUEST_DOOR' => "https://127.0.0.1:{$guestPort}",
        ]);

        $asked = new Component\Process\Process([
            'curl',
            '--silent',
            '--max-time',
            '5',
            '--unix-socket',
            "{$this->folder}/link.sock",
            '-H',
            'Journal-View-Host: journal.example',
            '--data',
            'ticket=fixture',
            'http://journal.example/view/screen',
        ]);

        $asked->start();

        $connection = stream_socket_accept($viewer, 5);

        $this->assertIsResource($connection, $this->errorsOfDoors());

        stream_set_timeout($connection, 5);

        $request = '';

        while (($line = fgets($connection)) !== false && $line !== "\r\n") {
            $request .= $line;
        }

        // The door still sends the body, so the answer waits for all of it.
        $body = stream_get_contents($connection, strlen('ticket=fixture'));

        fwrite($connection, "HTTP/1.1 200 OK\r\nConnection: close\r\nContent-Length: 5\r\n\r\nshown");

        fclose($connection);

        $asked->wait();

        $this->assertSame('shown', $asked->getOutput(), $this->errorsOfDoors());
        $this->assertStringStartsWith('POST /view/screen HTTP/1.1', $request);
        $this->assertSame('ticket=fixture', $body);
        $this->assertStringContainsString('Journal-View-Host: journal.example', $request);

        $address = "artifact-viewer:{$port}";

        $without = [
            'curl',
            '--silent',
            '--max-time',
            '5',
            '--resolve',
            "{$address}:127.0.0.1",
            '--cacert',
            "{$this->folder}/door.crt",
        ];

        $this->assertFalse(Process::run([...$without, "https://{$address}/view/screen"])->successful());
        $this->assertNotSame('shown', Process::run([...$without, "http://{$address}/view/screen"])->output());
    }

    public function test_the_viewer_is_reached_from_the_front_door_and_reaches_the_database_alone(): void
    {
        $helpers = File::get(base_path(self::CHART.'templates/_helpers.tpl'));

        preg_match_all('/"from" "([\w-]+)" "to" "([\w-]+)" "port" (\d+)/', $helpers, $edges, PREG_SET_ORDER);

        $viewer = array_values(array_filter(
            array_map(static fn (array $edge): string => "{$edge[1]}>{$edge[2]}:{$edge[3]}", $edges),
            static fn (string $edge): bool => str_contains($edge, 'artifact-viewer'),
        ));

        $this->assertSame(['web>artifact-viewer:54718', 'web>artifact-viewer:54719', 'artifact-viewer>postgres:5432'], $viewer);
    }

    public function test_one_viewer_runs_with_its_own_password_and_no_key_of_the_journal(): void
    {
        $chart = File::get(base_path(self::CHART.'templates/viewer.yaml'));

        $this->assertStringContainsString('replicas: 1', $chart);
        $this->assertStringContainsString('{maxSurge: 0, maxUnavailable: 1}', $chart);
        $this->assertStringContainsString('secretName: journal-viewer}', $chart);

        foreach (['APP_KEY', 'DB_PASSWORD', 'envFrom', 'journal.php', 'journal-app'] as $kept) {
            $this->assertStringNotContainsString($kept, $chart);
        }

        $limits = Yaml::parseFile(base_path(self::CHART.'values.yaml'))['resources']['viewer']['limits'];

        $this->assertSame([
            'cpu' => '1',
            'memory' => '512Mi',
        ], $limits);

        $this->assertStringContainsString(
            '-v viewer_password="$VIEWER_PASSWORD"',
            File::get(base_path(self::CHART.'templates/provision.yaml')),
        );
    }

    public function test_every_way_an_image_reaches_a_cluster_takes_the_viewers(): void
    {
        $cluster = File::get(base_path('installer/lib/cluster.sh'));

        // Every way in takes the images of this one list.
        $this->assertSame(1, substr_count($cluster, 'for image in credentials web hooks tunnel artifact-viewer'));
        $this->assertStringNotContainsString('"$1/tunnel:$2"', $cluster);
        $this->assertStringContainsString('--target artifact-viewer', $cluster);

        $this->assertStringContainsString(
            '--opt target=artifact-viewer',
            File::get(base_path('installer/lib/build-in-k3s.sh')),
        );
    }

    /**
     * @param  string  $file
     * @param  array<string, string>  $settings
     */
    private function startDoor(string $file, array $settings): void
    {
        $door = new Component\Process\Process(
            ['frankenphp', 'run', '--config', base_path(self::CHART.'files/'.$file), '--adapter', 'caddyfile'],
            null,
            $settings,
            timeout: 30,
        );

        $door->start();

        $this->doors[] = $door;

        $started = $door->waitUntil(
            static fn (string $type, string $output): bool => str_contains($output, 'serving initial configuration'),
        );

        $this->assertTrue($started, $door->getErrorOutput());
    }

    /**
     * @return string
     */
    private function errorsOfDoors(): string
    {
        return implode("\n", array_map(static fn (Component\Process\Process $door): string => $door->getErrorOutput(), $this->doors));
    }
}
