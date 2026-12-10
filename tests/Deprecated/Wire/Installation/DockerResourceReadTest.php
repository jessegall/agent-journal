<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use App\Engine\Docker\DockerClient;
use App\Engine\Docker\Dtos\ContainerLimit;
use App\Engine\Docker\Dtos\ContainerStart;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\TestCase;

#[OverTheWire]
final class DockerResourceReadTest extends TestCase
{
    public function test_it_reads_the_recorded_usage_and_capacity_over_the_engine_api(): void
    {
        $usageAddress = 'http://docker/containers/recorded-container/stats?stream=false';
        $capacityAddress = 'http://docker/info';
        Http::preventStrayRequests();
        Http::fake([
            $usageAddress => Http::response((string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/container-usage.json'))),
            $capacityAddress => Http::response((string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/machine-capacity.json'))),
        ]);
        $docker = $this->app->make(DockerClient::class);

        $usage = $docker->containerUsage('recorded-container');
        $capacity = $docker->machineCapacity();

        $this->assertSame(5_885_952, $usage->memoryBytes);
        $this->assertEqualsWithDelta(0.45, $usage->cpuPercent, 0.01);
        $this->assertSame(8, $capacity->cores);
        $this->assertSame($usage->memoryLimitBytes, $capacity->memoryBytes);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $usageAddress);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $capacityAddress);
    }

    public function test_it_sends_resource_limits_on_the_container_create_request(): void
    {
        $address = 'http://docker/containers/create?name=recorded-container';
        $recording = json_decode(
            (string) file_get_contents(base_path('tests/Deprecated/Fixtures/Docker/agent-container/created.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        Http::preventStrayRequests();
        Http::fake([$address => Http::response($recording['body'], $recording['status'])]);
        $docker = $this->app->make(DockerClient::class);

        $docker->createContainer(new ContainerStart(
            'agent-image',
            'recorded-container',
            ['sleep', '30'],
            limit: ContainerLimit::of(2.5, 6),
        ));

        Http::assertSent(fn (Request $request) => $request->url() === $address
            && data_get($request->data(), 'HostConfig.NanoCpus') === 2_500_000_000
            && data_get($request->data(), 'HostConfig.Memory') === 6_000_000_000);
    }
}
