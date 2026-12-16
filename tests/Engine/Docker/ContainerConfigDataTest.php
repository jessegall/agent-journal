<?php

declare(strict_types=1);

namespace Tests\Engine\Docker;

use App\Engine\Docker\Data\ContainerConfigData;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(ContainerConfigData::class)]
final class ContainerConfigDataTest extends EngineTestCase
{
    public function test_a_docker_daemon_gets_the_tun_device_the_lifted_protections_and_the_network_of_its_writer(): void
    {
        $start = ContainerStart::from(['image' => 'daemon', 'name' => 'daemon-1', 'command' => ['dockerd']]);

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
        $start = ContainerStart::from(['image' => 'agent', 'name' => 'agent-1', 'command' => ['sleep']]);

        $hostConfig = ContainerConfigData::fromStart($start->withGroup('1000'))->toArray()['HostConfig'];

        $this->assertSame(['1000'], $hostConfig['GroupAdd']);
        $this->assertArrayNotHasKey('Devices', $hostConfig);
        $this->assertArrayNotHasKey('SecurityOpt', $hostConfig);
        $this->assertArrayNotHasKey('NetworkMode', $hostConfig);
    }
}
