<?php

declare(strict_types=1);

namespace Tests\Engine\Docker;

use App\Engine\Docker\Data\ContainerConfigData;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Enums\ContainerPurpose;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ContainerConfigData::class)]
final class ContainerConfigDataTest extends EngineTestCase
{
    public function test_a_docker_daemon_gets_the_tun_device_the_lifted_protections_and_the_network_of_its_writer(): void
    {
        $start = new ContainerStart(image: 'daemon', name: 'daemon-1', command: ['dockerd']);

        $hostConfig = ContainerConfigData::fromStart($start->asDockerDaemonOn('writer-1'))->toArray()['HostConfig'];

        $this->assertSame('/dev/net/tun', $hostConfig['Devices'][0]['PathOnHost']);
        $this->assertSame(['seccomp=unconfined', 'apparmor=unconfined'], $hostConfig['SecurityOpt']);
        $this->assertSame([], $hostConfig['MaskedPaths']);
        $this->assertSame([], $hostConfig['ReadonlyPaths']);
        $this->assertSame('container:writer-1', $hostConfig['NetworkMode']);
        $this->assertArrayNotHasKey('GroupAdd', $hostConfig);
    }

    public function test_an_ordinary_container_requests_none_of_it_and_a_joined_group_is_added(): void
    {
        $start = new ContainerStart(image: 'agent', name: 'agent-1', command: ['sleep']);

        $hostConfig = ContainerConfigData::fromStart($start->withGroup('1000'))->toArray()['HostConfig'];

        $this->assertSame(['1000'], $hostConfig['GroupAdd']);
        $this->assertArrayNotHasKey('Devices', $hostConfig);
        $this->assertArrayNotHasKey('SecurityOpt', $hostConfig);
        $this->assertArrayNotHasKey('NetworkMode', $hostConfig);
    }

    public function test_no_program_of_an_agents_container_can_gain_rights(): void
    {
        $start = new ContainerStart(image: 'agent', name: 'agent-1', command: ['sleep']);

        foreach ([ContainerPurpose::Agent, ContainerPurpose::Driver] as $purpose) {
            $hostConfig = ContainerConfigData::fromStart($start->withPurpose($purpose))->toArray()['HostConfig'];

            $this->assertSame(['no-new-privileges'], $hostConfig['SecurityOpt']);
        }
    }

    public function test_an_annotation_is_sent_with_the_container_and_left_out_without_one(): void
    {
        $start = new ContainerStart(image: 'agent', name: 'agent-1', command: ['sleep']);

        $annotated = ContainerConfigData::fromStart($start->withAnnotation('journal.note', 'one'))->toArray();

        $this->assertSame(['journal.note' => 'one'], $annotated['HostConfig']['Annotations']);
        $this->assertArrayNotHasKey('Annotations', ContainerConfigData::fromStart($start)->toArray()['HostConfig']);
    }

    public function test_an_isolated_container_reaches_no_network_and_writes_only_to_its_scratch_folder(): void
    {
        $start = new ContainerStart(image: 'checker', name: 'checker-1', command: []);

        $isolated = $start->isolatedWithin(ContainerLimit::of(cores: 2, memory: 1));
        $hostConfig = ContainerConfigData::fromStart($isolated)->toArray()['HostConfig'];

        $this->assertSame('none', $hostConfig['NetworkMode']);
        $this->assertTrue($hostConfig['ReadonlyRootfs']);
        $this->assertSame(['/tmp'], array_keys($hostConfig['Tmpfs']));
        $this->assertSame(['ALL'], $hostConfig['CapDrop']);
        $this->assertSame(['no-new-privileges'], $hostConfig['SecurityOpt']);
        $this->assertSame(256, $hostConfig['PidsLimit']);
        $this->assertSame(1_000_000_000, $hostConfig['Memory']);
        $this->assertSame('1m', $hostConfig['LogConfig']['Config']['max-size']);
    }

    public function test_a_user_is_sent_with_the_container_and_left_out_without_one(): void
    {
        $start = new ContainerStart(image: 'checker', name: 'checker-1', command: []);

        $this->assertSame('10001:10001', ContainerConfigData::fromStart($start->asUser('10001:10001'))->toArray()['User']);
        $this->assertArrayNotHasKey('User', ContainerConfigData::fromStart($start)->toArray());
    }

    public function test_an_entrypoint_is_sent_only_when_the_start_names_one(): void
    {
        $start = new ContainerStart(image: 'checker', name: 'checker-1', command: ['list']);

        $named = ContainerConfigData::fromStart($start->withEntrypoint(['sh', '-c']))->toArray();

        $this->assertSame(['sh', '-c'], $named['Entrypoint']);
        $this->assertArrayNotHasKey('Entrypoint', ContainerConfigData::fromStart($start)->toArray());
    }

    public function test_a_program_with_a_long_answer_gets_a_larger_bounded_log(): void
    {
        $start = new ContainerStart(image: 'checker', name: 'checker-1', command: []);

        $hostConfig = ContainerConfigData::fromStart($start->withLogOf(16))->toArray()['HostConfig'];

        $this->assertSame(['max-size' => '16m', 'max-file' => '1'], $hostConfig['LogConfig']['Config']);

        $ordinary = ContainerConfigData::fromStart($start)->toArray()['HostConfig']['LogConfig'];

        $this->assertSame(['max-size' => '10m', 'max-file' => '3'], $ordinary['Config']);
    }
}
