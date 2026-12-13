<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\DockerClient;
use App\Engine\Docker\Dtos\ContainerInspection;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Http;

#[EngineTest(ContainerInspection::class)]
final class ContainerInspectionTest extends EngineTestCase
{
    /**
     * What the real Docker sent for a container that runs only its image's entrypoint, with a fake id.
     */
    private const string RESPONSE = '{"Id":"01jc","State":{"Status":"created","Running":false,"Paused":false,"Restarting":false,"OOMKilled":false,"Dead":false,"Pid":0,"ExitCode":0,"Error":"","StartedAt":"0001-01-01T00:00:00Z","FinishedAt":"0001-01-01T00:00:00Z"},"Config":{"Image":"alpine:3.20","Cmd":null,"WorkingDir":"/","Labels":{}},"Mounts":[]}';

    public function test_a_container_without_a_command_is_read_with_an_empty_command(): void
    {
        Http::fake(['docker/containers/01jc/json' => Http::response(self::RESPONSE)]);

        $inspection = $this->app->make(DockerClient::class)->inspectContainer('01jc');

        $this->assertSame([], $inspection->config->command);
        $this->assertSame('alpine:3.20', $inspection->config->image);
    }
}
