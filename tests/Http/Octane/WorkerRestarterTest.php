<?php

declare(strict_types=1);

namespace Tests\Http\Octane;

use App\Http\Octane\WorkerRestarter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Octane\FrankenPhp\ServerProcessInspector;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkerRestarter::class)]
final class WorkerRestarterTest extends EngineTestCase
{
    public function test_a_reload_restarts_the_workers_and_never_the_server(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*/frankenphp/workers/restart' => Http::response()]);

        $this->app->make(ServerProcessInspector::class)->reloadServer();

        Http::assertSentCount(1);
        Http::assertSent(static fn (Request $request): bool => $request->method() === 'POST');
    }
}
