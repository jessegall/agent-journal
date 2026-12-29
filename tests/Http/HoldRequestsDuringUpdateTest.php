<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Updates\RedisProbe;
use App\Engine\Updates\UpdateHold;
use App\Engine\Updates\WaitingRequestLimit;
use App\Http\Middleware\HoldRequestsDuringUpdate;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Sleep;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use RedisException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RestartingRedis;

#[TestSubject(HoldRequestsDuringUpdate::class)]
final class HoldRequestsDuringUpdateTest extends EngineTestCase
{
    /**
     * How often an address on which Redis fails halfway was reached.
     */
    private int $served = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.maintenance.driver' => 'array',
            'journal.updates.hand_over_file' => storage_path('framework/testing/handed-over-'.uniqid()),
            'journal.updates.waiting_folder' => storage_path('framework/testing/waiting-'.uniqid()),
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
    #[TestWith(['/hooks/journal/processes'])]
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

    public function test_a_request_waits_while_redis_restarts_and_is_served_after_that(): void
    {
        $served = $this->get('/login')->status();
        $redis = new RestartingRedis();

        $this->app->instance(RedisProbe::class, new RedisProbe($redis, 'redis', 'array'));

        Sleep::whenFakingSleep(fn () => $redis->isRunning = true);

        $this->get('/login')->assertStatus($served);

        Sleep::assertSleptTimes(1);
    }

    public function test_the_page_that_says_the_journal_is_unavailable_needs_no_redis(): void
    {
        $this->withExceptionHandling();
        $this->withoutRedis();

        $this->get('/login')->assertServiceUnavailable()->assertHeader('Retry-After', 1);
    }

    public function test_a_sign_in_without_redis_is_refused_at_once(): void
    {
        $this->withExceptionHandling();
        $this->withoutRedis();

        $this->post('/login')->assertServiceUnavailable()->assertHeaderMissing('Retry-After');

        Sleep::assertNeverSlept();
    }

    public function test_a_hook_without_redis_is_refused_for_now_and_a_tool_goes_back(): void
    {
        $this->withExceptionHandling();
        $this->withoutRedis();

        $this->post('/hooks/claude')->assertServiceUnavailable()->assertHeader('Retry-After', 1);
        $this->postJson('/agent/mcp/v1')->assertStatus(307)->assertRedirect(url('/agent/mcp/v1'));
    }

    public function test_only_so_many_requests_wait_for_redis_and_the_others_are_refused_at_once(): void
    {
        $this->withExceptionHandling();
        $this->withoutRedis();

        config(['journal.updates.waiting_limit' => 1]);

        $waiting = $this->app->make(WaitingRequestLimit::class)->take()->get();

        $this->get('/login')->assertServiceUnavailable()->assertHeader('Retry-After', 1);

        Sleep::assertNeverSlept();

        $waiting->close();
    }

    public function test_a_page_that_was_halfway_when_redis_went_is_requested_once_more(): void
    {
        $this->failingRoute('Connection lost');

        $repeated = $this->get('/test-halfway?from=chat');

        $repeated->assertStatus(307)->assertRedirect(url('/test-halfway?from=chat'))->assertPlainCookie('journal-repeated');

        $this->withUnencryptedCookie('journal-repeated', '1')->get('/test-halfway')->assertInternalServerError();
    }

    public function test_what_was_sent_when_redis_went_is_never_done_twice(): void
    {
        $this->failingRoute('Connection lost');

        $this->post('/test-halfway')->assertInternalServerError();

        $this->assertSame(1, $this->served);
    }

    #[TestWith(['Redis server went away'])]
    #[TestWith(['read error on connection to redis:6379'])]
    #[TestWith(['Error while reading line from the server'])]
    #[TestWith(['Connection refused'])]
    #[TestWith(['Connection closed'])]
    #[TestWith(['Connection reset by peer'])]
    #[TestWith(['Broken pipe'])]
    public function test_each_way_redis_says_it_is_gone_is_known(string $message): void
    {
        $this->assertTrue(RedisProbe::isLost(new RedisException($message)));
    }

    public function test_a_failure_that_is_no_lost_redis_stays_visible(): void
    {
        $this->failingRoute('WRONGTYPE Operation against a key holding the wrong kind of value');

        $this->get('/test-halfway')->assertInternalServerError();
    }

    public function test_a_call_of_a_program_that_was_halfway_is_not_repeated(): void
    {
        $this->failingRoute('Connection lost');

        $this->get('/test-halfway-program')->assertInternalServerError();
    }

    /**
     * Adds a page, an address to send to and one of a program, on which Redis fails halfway with the message.
     */
    private function failingRoute(string $message): void
    {
        $this->withExceptionHandling();

        $fail = function () use ($message): never {
            $this->served++;

            throw new RedisException($message);
        };

        Route::middleware('web')->match(['get', 'post'], '/test-halfway', $fail);
        Route::get('/test-halfway-program', $fail)->withoutMiddleware(PreventRequestForgery::class);
    }

    /**
     * Keeps the sessions and the cache in a Redis that is not there, for every connection to it.
     */
    private function withoutRedis(): void
    {
        config([
            'session.driver' => 'redis',
            'cache.default' => 'redis',
        ]);

        foreach (['default', 'cache', 'probe'] as $connection) {
            config([
                "database.redis.{$connection}.host" => '127.0.0.1',
                "database.redis.{$connection}.port" => 1,
            ]);
        }

        $this->app->forgetInstance('redis');
    }
}
