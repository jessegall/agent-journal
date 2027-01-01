<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use Domain\Demos\Support\DemoProbe;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DemoProbe::class)]
final class DemoProbeTest extends EngineTestCase
{
    public function test_any_answer_counts_and_only_its_headers_are_asked_for(): void
    {
        Http::fake(['demo/*' => Http::response('', 404)]);

        $this->assertTrue($this->app->make(DemoProbe::class)->answers('/run/demo/app.sock'));

        Http::assertSentCount(1);
        Http::assertSent(static fn (Request $request): bool => $request->method() === 'HEAD');
    }

    public function test_an_app_that_takes_no_connection_does_not_answer(): void
    {
        Sleep::fake(syncWithCarbon: true);
        Http::fake(static fn () => throw new ConnectionException('refused'));

        $this->assertFalse($this->app->make(DemoProbe::class)->answers('/run/demo/app.sock'));
    }
}
