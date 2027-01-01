<?php

declare(strict_types=1);

namespace Tests\Engine\Docker;

use App\Engine\Docker\ClientSocketDockers;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClientSocketDockers::class)]
final class ClientSocketDockersTest extends EngineTestCase
{
    public function test_a_docker_on_another_socket_is_asked_there(): void
    {
        Http::fake(['*/images/json*' => Http::response([])]);

        $docker = $this->app->make(ClientSocketDockers::class)->at('/run/other/docker.sock');

        $this->assertSame([], $docker->images());

        Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), '/images/json'));
    }
}
