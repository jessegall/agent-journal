<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\ServedRequestRecorder;

#[EngineTest(ServedRequestRecorder::class)]
final class ServedRequestRecorderTest extends EngineTestCase
{
    public function test_a_request_to_a_page_is_recorded_with_its_method_path_status_and_duration(): void
    {
        $this->actor();

        $this->get(route('setup.accounts'))->assertOk();

        $this->assertDatabaseCount('request_log_entries', 1);

        $this->assertDatabaseHas('request_log_entries', [
            'method' => 'GET',
            'path' => '/setup/accounts',
            'status' => 200,
        ]);

        $this->assertGreaterThanOrEqual(0, RequestLogEntry::query()->firstOrFail()->duration_ms);
    }

    public function test_the_health_route_is_not_recorded(): void
    {
        $this->get('/up');

        $this->assertDatabaseCount('request_log_entries', 0);
    }

    public function test_a_request_to_a_sensitive_route_or_to_no_route_is_not_recorded(): void
    {
        $this->withExceptionHandling();

        $this->post(route('integrations.imports.credentials'));
        $this->get('/no-page-lives-here');

        $this->assertDatabaseCount('request_log_entries', 0);
    }
}
