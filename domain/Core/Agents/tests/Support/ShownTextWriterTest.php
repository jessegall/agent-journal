<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunTextKeeper;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Domain\Core\Agents\Support\ShownTextWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShownTextWriter::class)]
final class ShownTextWriterTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;

    /**
     * The sample line.
     */
    private const string SAMPLE_LINE = 'I look at the folder.';

    public function test_a_line_of_a_turn_the_journal_runs_stands_above_the_next_tool_once(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::SAMPLE_LINE);

        $this->toolRequestOf($agent);
        $this->toolRequestOf($agent);

        $this->show($origin, 2, 'It is there.');

        $this->assertSame([self::SAMPLE_LINE], $this->bodies());
        $this->assertSame(['It is there.'], $this->app->make(RunTextLog::class)->textsOf($origin));
        $this->assertSame(['text-1' => 21], $this->app->make(RunTextLog::class)->lengthsInMessagesOf($origin));
    }

    public function test_a_line_the_driver_tells_of_later_stands_where_it_was_written(): void
    {
        $agent = $this->agentActor();
        $this->runIn($agent, $this->actor());

        $this->freezeSecond();
        $this->toolRequestOf($agent, ['journal_texts' => [['id' => 'a', 'text' => self::SAMPLE_LINE, 'secondsAgo' => 6]]]);

        $message = DB::table('messages')->sole();

        $this->assertSame(self::SAMPLE_LINE, $message->body);
        $this->assertTrue(now()->subSeconds(6)->equalTo($message->created_at));
    }

    public function test_what_a_turn_wrote_until_it_was_stopped_stays_as_its_message(): void
    {
        $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->toolRequestOf($agent);
        $this->show($origin, 1, self::SAMPLE_LINE);
        $this->dispatch(new StopDriverRunCommand($origin->runId));
        $this->show($origin, 2, 'A last word.');

        $this->assertSame([self::SAMPLE_LINE], $this->bodies());
        $this->assertSame(['A last word.'], $this->app->make(RunTextLog::class)->textsOf($origin));

        $this->dispatch(new EndDriverRunCommand($origin->runId));

        $this->assertSame([], $this->app->make(RunTextLog::class)->textsOf($origin));
    }

    public function test_a_line_another_message_takes_in_while_its_write_waits_is_not_written_again(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());
        $texts = $this->app->make(RunTextLog::class);

        $this->show($origin, 1, self::SAMPLE_LINE);

        [$waiting] = $this->app->make(ShownTextWriter::class)->batchesOfStopped($origin);

        $texts->writeUnwritten($origin, static fn (array $taken): bool => $taken === [self::SAMPLE_LINE]);

        $this->assertSame([], iterator_to_array($waiting->steps));

        $this->show($origin, 2, 'It is there.');
        $this->toolRequestOf($agent);

        $this->assertSame(['It is there.'], $this->bodies());
    }

    public function test_a_tool_goes_on_while_another_writes_the_texts_and_the_next_one_writes_the_line(): void
    {
        Sleep::fake(syncWithCarbon: true);
        $this->beforeApplicationDestroyed(static fn () => Sleep::fake(false));

        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->actor());

        $this->show($origin, 1, self::SAMPLE_LINE);

        $this->app->make(RunTextLog::class)->writeUnwritten($origin, function () use ($agent): bool {
            $this->toolRequestOf($agent);

            return false;
        });

        $this->assertSame([], $this->bodies());

        $this->toolRequestOf($agent);

        $this->assertSame([self::SAMPLE_LINE], $this->bodies());
    }

    public function test_a_line_waits_for_the_end_of_the_turn_where_another_agent_would_read_it(): void
    {
        $agent = $this->agentActor();
        $origin = $this->runIn($agent, $this->agentActor());

        $this->show($origin, 1, self::SAMPLE_LINE);

        $this->toolRequestOf($agent);

        $this->assertSame([], $this->bodies());
    }

    /**
     * A turn of the agent in an inbox it shares with the other one, which its hooks call with.
     */
    private function runIn(Actor $agent, Actor $other): RunOrigin
    {
        $inbox = $this->domain(InboxesApi::class)->create('Work', $agent, $other);

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        $this->app->make(CurrentRun::class)->enter($run);

        return DriverRun::query()->findOrFail($run->id)->origin();
    }

    /**
     * Has the agent write a whole text of its turn.
     */
    private function show(RunOrigin $origin, int $number, string $words): void
    {
        $keeper = new RunTextKeeper($this->app->make(RunTextLog::class));

        $keeper->receive($origin, new TurnTextPiece(DriverTextType::Thinking, $number, 1, 'I wonder.'));
        $keeper->receive($origin, new TurnTextPiece(DriverTextType::Reply, $number, 1, $words));
    }

    /**
     * The bodies of every message, oldest first.
     *
     * @return list<string>
     */
    private function bodies(): array
    {
        return DB::table('messages')->orderBy('id')->pluck('body')->all();
    }
}
