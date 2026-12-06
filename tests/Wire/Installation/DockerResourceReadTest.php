<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use App\Docker\Contracts\DockerApi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\TestCase;

#[OverTheWire]
final class DockerResourceReadTest extends TestCase
{
    public function test_it_reads_the_recorded_usage_and_capacity_over_the_engine_api(): void
    {
        $usageAddress = 'http://docker/containers/recorded-container/stats?stream=false';
        $capacityAddress = 'http://docker/info';
        Http::preventStrayRequests();
        Http::fake([
            $usageAddress => Http::response((string) file_get_contents(base_path('tests/Fixtures/Docker/container-usage.json'))),
            $capacityAddress => Http::response((string) file_get_contents(base_path('tests/Fixtures/Docker/machine-capacity.json'))),
        ]);
        $docker = $this->app->make(DockerApi::class);

        $usage = $docker->containerUsage('recorded-container');
        $capacity = $docker->machineCapacity();

        $this->assertSame(5_885_952, $usage->memoryBytes);
        $this->assertEqualsWithDelta(0.45, $usage->cpuPercent, 0.01);
        $this->assertSame(8, $capacity->cores);
        $this->assertSame($usage->memoryLimitBytes, $capacity->memoryBytes);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $usageAddress);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === $capacityAddress);
    }
}
