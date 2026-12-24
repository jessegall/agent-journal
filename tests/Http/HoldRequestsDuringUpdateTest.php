<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Updates\UpdateHold;
use App\Http\Middleware\HoldRequestsDuringUpdate;
use Illuminate\Support\Sleep;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(HoldRequestsDuringUpdate::class)]
final class HoldRequestsDuringUpdateTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.maintenance.driver' => 'array',
            'journal.updates.hand_over_file' => storage_path('framework/testing/handed-over-'.uniqid()),
        ]);

        Sleep::fake();
    }

    public function test_a_request_made_while_an_update_holds_the_journal_waits_and_is_served_once_the_hold_ends(): void
    {
        $served = $this->get('/login')->status();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        Sleep::whenFakingSleep(fn () => $this->app->maintenanceMode()->deactivate());

        $this->get('/login')->assertStatus($served);

        Sleep::assertSleptTimes(1);
    }

    public function test_a_request_held_by_an_app_that_handed_over_goes_back_to_the_same_address(): void
    {
        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->app->make(UpdateHold::class)->handOver();

        $this->get('/login?from=chat')->assertStatus(307)->assertRedirect(url('/login?from=chat'));
    }

    #[TestWith(['/hooks/claude'])]
    #[TestWith(['/hooks/journal/terminal-wake'])]
    #[TestWith(['/shell-lines'])]
    #[TestWith(['/shell-segments/01hold'])]
    #[TestWith(['/projects/transfers'])]
    #[TestWith(['/terminal/sessions/sign'])]
    public function test_a_script_beside_an_agent_hears_that_it_can_try_again(string $address): void
    {
        $this->withExceptionHandling();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->app->make(UpdateHold::class)->handOver();

        $this->post($address)->assertServiceUnavailable()->assertHeader('Retry-After', 1);
    }

    public function test_a_sign_in_is_refused_at_once_and_never_sent_a_second_time(): void
    {
        $this->withExceptionHandling();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->app->make(UpdateHold::class)->handOver();

        $this->post('/login')->assertServiceUnavailable()->assertHeaderMissing('Retry-After');

        Sleep::assertNeverSlept();
    }

    public function test_the_health_check_answers_at_once_while_the_app_is_held(): void
    {
        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->get('/up')->assertOk();

        Sleep::assertNeverSlept();
    }

    public function test_a_request_held_too_long_is_refused_as_before(): void
    {
        $this->withExceptionHandling();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->get('/login')->assertServiceUnavailable()->assertHeader('Retry-After', 1);
    }

    public function test_a_tool_of_an_agent_that_is_held_too_long_goes_back_and_is_never_refused(): void
    {
        $this->withExceptionHandling();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->postJson('/agent/mcp/v1')->assertStatus(307)->assertRedirect(url('/agent/mcp/v1'));
    }

    public function test_a_held_request_is_refused_before_the_request_time_limit_cuts_it_off(): void
    {
        $this->withExceptionHandling();

        config(['octane.max_execution_time' => 10]);

        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->get('/login')->assertServiceUnavailable();

        Sleep::assertSleptTimes(20);
    }
}
