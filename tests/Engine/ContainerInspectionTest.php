<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Data\MountConfigData;
use App\Engine\Docker\DockerClient;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Docker\Exceptions\MountReportInvalid;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ContainerInspection::class)]
final class ContainerInspectionTest extends EngineTestCase
{
    /**
     * What the real Docker sent for a container that runs only its image's entrypoint, with a fake id.
     */
    private const string RESPONSE = '{"Id":"01jc","State":{"Status":"created","Running":false,"Paused":false,"Restarting":false,"OOMKilled":false,"Dead":false,"Pid":0,"ExitCode":0,"Error":"","StartedAt":"0001-01-01T00:00:00Z","FinishedAt":"0001-01-01T00:00:00Z"},"Config":{"Image":"alpine:3.20","Cmd":null,"WorkingDir":"/","Labels":{}},"Mounts":[]}';

    /**
     * A container with one folder of a volume mounted, as Docker 29 reports it: the folder only in its host configuration.
     */
    private const string VOLUME_FOLDER_RESPONSE = '{"Id":"01jd","State":{"Status":"created","Running":false,"ExitCode":0,"StartedAt":"0001-01-01T00:00:00Z"},"Config":{"Image":"alpine:3.20","Cmd":["true"],"WorkingDir":"/","Labels":{}},"Mounts":[{"Type":"volume","Name":"journal-project-1","Source":"/var/lib/docker/volumes/journal-project-1/_data","Destination":"/projects/common/.git","Driver":"local","Mode":"z","RW":true,"Propagation":""}],"HostConfig":{"Mounts":[{"Type":"volume","Source":"journal-project-1","Target":"/projects/common/.git","VolumeOptions":{"NoCopy":true,"Subpath":".git"}}]}}';

    public function test_a_volume_folder_is_reported_with_the_folder_its_host_configuration_names(): void
    {
        Http::fake(['docker/containers/01jd/json' => Http::response(self::VOLUME_FOLDER_RESPONSE)]);

        $inspection = $this->app->make(DockerClient::class)->inspectContainer('01jd');
        $reported = $inspection->reportedMounts()[0];

        $this->assertTrue(Mount::volumeFolder('journal-project-1', '.git', '/projects/common/.git', false)->isReportedAs($reported));
        $this->assertFalse(Mount::writable('journal-project-1', '/projects/common/.git')->isReportedAs($reported));
    }

    public function test_a_volume_folder_is_configured_as_docker_keeps_it(): void
    {
        $configured = MountConfigData::fromMount(Mount::volumeFolder('journal-project-1', '.git', '/projects/common/.git', false));
        $recorded = json_decode(self::VOLUME_FOLDER_RESPONSE, true)['HostConfig']['Mounts'][0];

        $this->assertEquals($recorded['VolumeOptions'], $configured->toArray()['VolumeOptions']);
    }

    public function test_a_target_configured_twice_is_refused(): void
    {
        $response = json_decode(self::VOLUME_FOLDER_RESPONSE, true);

        $response['HostConfig']['Mounts'][] = $response['HostConfig']['Mounts'][0];

        $this->expectException(MountReportInvalid::class);

        ContainerInspection::from($response)->reportedMounts();
    }

    public function test_a_container_without_a_command_is_read_with_an_empty_command(): void
    {
        Http::fake(['docker/containers/01jc/json' => Http::response(self::RESPONSE)]);

        $inspection = $this->app->make(DockerClient::class)->inspectContainer('01jc');

        $this->assertSame([], $inspection->config->command);
        $this->assertSame('alpine:3.20', $inspection->config->image);
    }

    public function test_a_container_with_the_wanted_labels_on_different_bytes_is_no_match(): void
    {
        $wanted = new ContainerStart(image: 'sha256:wanted', name: 'journal-agent-1', command: [
            'sleep',
        ])->withDigestLabel();

        $running = static fn (string $image, array $ofImage = []): ContainerInspection => ContainerInspection::from([
            'Id' => 'c1',
            'Image' => $image,
            'State' => [
                'Running' => true,
                'ExitCode' => 0,
                'Status' => 'running',
                'StartedAt' => '2026-12-16T08:00:00Z',
            ],
            'Config' => [
                'Image' => 'sha256:wanted',
                'Cmd' => ['sleep'],
                'WorkingDir' => '',
                'Labels' => [...$wanted->labels, ...$ofImage],
            ],
            'Mounts' => [],
        ]);

        $this->assertTrue($running('sha256:wanted')->matchesImageAndStart($wanted));
        $this->assertFalse($running('sha256:other')->matchesImageAndStart($wanted));

        // Docker reports the labels of the image as those of the container.
        $ofImage = [ProviderImageDescriber::CONTRACT_LABEL => 'c1', 'journal.later' => 'yes'];

        $this->assertTrue($running('sha256:wanted', $ofImage)->matchesImageAndStart($wanted));
    }

    public function test_the_purpose_of_a_container_does_not_count_so_one_made_without_it_stays(): void
    {
        $plain = new ContainerStart(image: 'sha256:wanted', name: 'journal-agent-1', command: ['sleep']);

        $this->assertSame($plain->digest(), $plain->withPurpose(ContainerPurpose::Agent)->digest());
        $this->assertNotSame($plain->digest(), $plain->asTemporary()->digest());
    }

    public function test_a_temporary_container_is_a_short_task_unless_its_purpose_says_more(): void
    {
        $plain = new ContainerStart(image: 'sha256:wanted', name: 'journal-1', command: ['sleep']);
        $label = ContainerStart::PURPOSE_LABEL;

        $this->assertSame(ContainerPurpose::Task->value, $plain->asTemporary()->labels[$label]);

        $driver = $plain->withPurpose(ContainerPurpose::Driver)->asTemporary();

        $this->assertSame(ContainerPurpose::Driver->value, $driver->labels[$label]);
        $this->assertSame(ContainerPurpose::Docker->value, $plain->asDockerDaemonOn('c1')->labels[$label]);
    }

    public function test_a_container_with_other_annotations_is_no_match_and_one_of_docker_does_not_count(): void
    {
        $plain = new ContainerStart(image: 'sha256:wanted', name: 'journal-agent-1', command: ['sleep']);
        $wanted = $plain->withAnnotation('journal.note', 'one')->withDigestLabel();

        $running = static fn (array|null $annotations): ContainerInspection => ContainerInspection::from([
            'Id' => 'c1',
            'Image' => 'sha256:wanted',
            'State' => [
                'Running' => true,
                'ExitCode' => 0,
                'Status' => 'running',
                'StartedAt' => '2026-12-16T08:00:00Z',
            ],
            'Config' => [
                'Image' => 'sha256:wanted',
                'Cmd' => ['sleep'],
                'WorkingDir' => '',
                'Labels' => $wanted->labels,
            ],
            'Mounts' => [],
            'HostConfig' => ['Annotations' => $annotations],
        ]);

        $this->assertTrue($running(['journal.note' => 'one', 'docker.own' => 'x'])->matchesImageAndStart($wanted));
        $this->assertFalse($running(['journal.note' => 'two'])->matchesImageAndStart($wanted));
        $this->assertFalse($running(null)->matchesImageAndStart($wanted));
        $this->assertFalse($running(['journal.note' => 'one'])->matchesImageAndStart($plain));
    }
}
