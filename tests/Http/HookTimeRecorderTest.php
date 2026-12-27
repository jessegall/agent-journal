<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Hours\HookHourLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Middleware\HookTimeRecorder;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HookTimeRecorder::class)]
final class HookTimeRecorderTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_the_times_of_a_hook_are_written_after_its_answer(): void
    {
        $this->startRun();

        $countAtReply = -1;

        $this->app->make(Dispatcher::class)->listen(RequestHandled::class, static function () use (&$countAtReply): void {
            $countAtReply = DB::table(HookHourLog::TABLE)->count();
        });

        $this->hook()->assertOk();

        $hour = DB::table(HookHourLog::TABLE)->sole();

        $this->assertSame(0, $countAtReply);
        $this->assertSame([StreamJsonDriver::key(), 'PreToolUse', 'shell'], [$hour->driver, $hour->hook_type, $hour->tool_type]);
        $this->assertSame([1, 1], [$hour->hooks, $hour->lines]);
        $this->assertGreaterThanOrEqual($hour->walked_ms, $hour->replied_ms);
    }

    /**
     * @param  string|null  $sentAgo  the milliseconds before now the header names, or words that are no time
     */
    #[TestWith(['400', 1, 400])]
    #[TestWith(['-5000', 1, 0])]
    #[TestWith([null, 0, 0])]
    #[TestWith(['soon', 0, 0])]
    #[TestWith(['900000000', 0, 0])]
    public function test_the_wait_at_the_front_door_is_counted_from_the_time_the_door_gives(
        string|null $sentAgo,
        int $doors,
        int $atLeast,
    ): void {
        $this->startRun();

        if ($sentAgo !== null) {
            $time = is_numeric($sentAgo) ? (string) (int) (microtime(true) * 1000 - (int) $sentAgo) : $sentAgo;

            $this->withHeader(HookTimeRecorder::DOOR_HEADER, $time);
        }

        $this->hook()->assertOk();

        $hour = DB::table(HookHourLog::TABLE)->sole();

        $this->assertSame($doors, $hour->doors);
        $this->assertGreaterThanOrEqual($atLeast, $hour->door_ms);
        $this->assertLessThan($atLeast + 2000, $hour->door_ms);
    }

    #[TestWith(['.docker/web/Caddyfile'])]
    #[TestWith(['installer/helm/journal/files/Caddyfile'])]
    public function test_each_front_door_gives_the_time_of_a_hook_in_place_of_one_a_caller_sent(string $door): void
    {
        $line = 'request_header /hooks/* '.HookTimeRecorder::DOOR_HEADER.' {time.now.unix_ms}';

        $this->assertStringContainsString($line, (string) file_get_contents(base_path($door)));
    }

    public function test_a_hook_whose_times_cannot_be_written_is_replied_and_recorded_all_the_same(): void
    {
        $this->startRun();

        Exceptions::fake();
        Schema::drop(HookHourLog::TABLE);

        $this->hook()->assertOk()->assertJsonPath('exitCode', 0);

        Exceptions::assertReported(QueryException::class);
        $this->assertSame(1, DriverRun::query()->sole()->hookCalls()->count());
    }

    /**
     * Opens a run whose driver sends hooks with the token.
     */
    private function startRun(): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agentActor()->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }

    /**
     * Sends the recorded hook of a shell command.
     */
    private function hook(): TestResponse
    {
        $recording = json_decode((string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')), true);

        return $this->withToken(self::TOKEN)->postJson('/hooks/claude', $recording['payloads']['shell command']);
    }
}
