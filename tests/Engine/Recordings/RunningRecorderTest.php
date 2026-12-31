<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Support\EnvironmentVariable;
use App\Engine\Options\Some;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Recordings\RecordedCause;
use App\Engine\Recordings\RecordedValues;
use App\Engine\Recordings\RunningRecorder;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\TurnQueue;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Database\QueryException;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PDOException;
use RuntimeException;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\FailAfterStockingCommand;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\Fixtures\StockBoxesTogetherCommand;
use Tests\Engine\Fixtures\StockTwoBoxesCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Journal\MemoryRecordedLines;
use Tests\Support\Journal\RecordedRun;

#[TestSubject(RunningRecorder::class)]
final class RunningRecorderTest extends TestDomainTestCase
{
    public function test_each_command_and_event_names_what_it_came_from_in_the_order_they_came(): void
    {
        $this->actor();

        $lines = $this->journal->recordChains();

        $this->dispatch(new StockTwoBoxesCommand());

        $this->assertSame([
            'StockTwoBoxesCommand',
            'BoxStocked First < StockTwoBoxesCommand',
            'StockBoxCommand Second < StockTwoBoxesCommand',
            'BoxStocked Second < StockBoxCommand Second',
        ], self::placesOf($lines));
    }

    public function test_an_event_names_the_command_that_raised_it_inside_another(): void
    {
        $this->actor();

        $lines = $this->journal->recordChains();

        $this->dispatch(new StockBoxesTogetherCommand());

        $this->assertSame([
            'StockBoxesTogetherCommand',
            'StockBoxCommand First < StockBoxesTogetherCommand',
            'StockBoxCommand After First < StockBoxesTogetherCommand',
            'BoxStocked First < StockBoxCommand First',
            'BoxStocked After First < StockBoxCommand After First',
        ], self::placesOf($lines));
    }

    public function test_what_a_listener_does_follows_from_the_event(): void
    {
        $this->actor();

        $lines = $this->journal->recordChains();

        Event::listen(BoxStocked::class, function (BoxStocked $event): void {
            if ($event->label === 'First') {
                $this->dispatch(new StockBoxCommand('Second'));
            }
        });

        $this->dispatch(new StockBoxCommand('First'));

        $this->assertSame([
            'StockBoxCommand First',
            'BoxStocked First < StockBoxCommand First',
            'StockBoxCommand Second < BoxStocked First',
            'BoxStocked Second < StockBoxCommand Second',
        ], self::placesOf($lines));
    }

    public function test_only_a_step_from_outside_is_stored_to_be_played_with_who_took_it(): void
    {
        $actor = $this->actor();
        $lines = $this->journal->recordChains();

        $this->dispatch(new StockBoxCommand('First'));

        [$command, $event] = $lines->added;

        $this->assertEquals(new StockBoxCommand('First'), unserialize($command->stored->get()));
        $this->assertSame($actor->actorId(), $command->actorId->get());
        $this->assertSame(['label' => 'First'], $command->values);
        $this->assertTrue($event->stored->isEmpty());
    }

    public function test_a_failure_is_recorded_after_what_failed_and_still_thrown(): void
    {
        $this->actor();

        $lines = $this->journal->recordChains();

        $this->assertThrows(fn () => $this->dispatch(new FailAfterStockingCommand()), RuntimeException::class);

        $this->assertSame([
            'FailAfterStockingCommand',
            'RuntimeException < FailAfterStockingCommand',
        ], self::placesOf($lines));
        $this->assertSame(RecordedType::Refusal, $lines->added[1]->type);
    }

    public function test_a_command_done_again_is_no_refusal_and_one_that_is_refused_stays_one(): void
    {
        $lines = $this->journal->recordChains();
        $recorder = $this->app->make(MessageRecorder::class);
        $met = new QueryException('pgsql', 'update boxes', [], new PDOException('It met another.'));
        $refused = new RuntimeException('No room.');
        $label = static fn (string $label): StockBoxCommand => new StockBoxCommand($label);

        // As the bus does a command again that met another, and then one that is refused.
        $recorder->during(new StockBoxesTogetherCommand(), static function () use ($recorder, $met, $label): void {
            rescue(static fn () => $recorder->duringPart($label('Fiction'), static fn () => throw $met), report: false);
            $recorder->doneAgain();
            $recorder->duringPart($label('Fiction'), static fn (): null => null);
        });

        rescue(static fn () => $recorder->during(
            new StockBoxesTogetherCommand(),
            static fn () => $recorder->duringPart($label('History'), static fn () => throw $refused),
        ), report: false);

        $again = $lines->added[3];

        $this->assertSame([
            'StockBoxesTogetherCommand',
            'StockBoxCommand Fiction < StockBoxesTogetherCommand',
            'StockBoxCommand Fiction < StockBoxesTogetherCommand',
            'StockBoxesTogetherCommand < StockBoxesTogetherCommand',
            'StockBoxesTogetherCommand',
            'StockBoxCommand History < StockBoxesTogetherCommand',
            'RuntimeException < StockBoxCommand History',
            'RuntimeException < StockBoxesTogetherCommand',
        ], self::placesOf($lines));
        $this->assertSame(RecordedType::DoneAgain, $again->type);
        $this->assertSame(['tries' => 2, 'undone' => [2]], $again->values);

        // Played again, the work counts once, and only the refusal is one.
        $this->assertSame([1, 3, 5, 6, 7, 8], array_column(RecordedRun::ofLines($lines->added)->lines, 'number'));
    }

    public function test_a_secret_is_written_nowhere(): void
    {
        $lines = $this->journal->recordChains();
        $command = new JoinAsUserCommand('01abc', 'a-very-secret-word');

        $this->app->make(MessageRecorder::class)->during($command, static fn (): null => null);

        $this->assertStringNotContainsString('a-very-secret-word', $lines->added[0]->toJson());
        $this->assertTrue(RecordedValues::holdSecret($lines->added[0]->values));
        $this->assertTrue($lines->added[0]->stored->isEmpty());
    }

    public function test_a_secret_in_what_a_value_keeps_to_itself_is_found_too(): void
    {
        $bag = new EnvironmentVariableBag(new EnvironmentVariable('TOKEN', new Some('a-very-secret-word')));
        $values = $this->app->make(RecordedValues::class)->of($bag);

        $this->assertTrue(RecordedValues::holdSecret($values));
        $this->assertStringNotContainsString('a-very-secret-word', json_encode($values, JSON_THROW_ON_ERROR));
    }

    public function test_a_command_that_takes_waiting_work_is_passed_over_so_that_work_comes_from_outside(): void
    {
        $lines = $this->journal->recordChains();
        $taking = new HandleHookEventsCommand($this->actor()->actorId());

        $this->app->make(MessageRecorder::class)->during(
            $taking,
            fn (): mixed => $this->dispatch(new StockBoxCommand('First')),
        );

        $this->assertSame([
            'StockBoxCommand First',
            'BoxStocked First < StockBoxCommand First',
        ], self::placesOf($lines));
    }

    public function test_a_turn_of_an_agent_follows_from_nothing_and_any_other_job_from_what_queued_it(): void
    {
        $this->actor();

        $this->journal->recordChains();

        $job = $this->createStub(Job::class);
        $recorder = $this->app->make(MessageRecorder::class);
        $cause = $this->app->make(RecordedCause::class);
        $isCaused = static fn (): bool => $cause->current('test')->isDefined();

        $recorder->during(new BoxStocked('01abc'), function () use ($job, $isCaused): void {
            $job->method('payload')->willReturn(['illuminate:log:context' => Context::dehydrate()]);

            event(new JobProcessing('redis', $job));

            $this->assertTrue($isCaused());

            event(new JobProcessing(TurnQueue::CONNECTION, $job));

            $this->assertFalse($isCaused());
        });
    }

    public function test_recording_asks_the_database_nothing(): void
    {
        $this->actor();

        $plain = $this->queriesOf(new StockBoxCommand('First'));

        $this->journal->recordChains();

        $this->assertSame($plain, $this->queriesOf(new StockBoxCommand('Second')));
    }

    /**
     * Each line with the line it came from, without the ones that hand an event to the states.
     *
     * @param  MemoryRecordedLines  $lines
     * @return list<string>
     */
    private static function placesOf(MemoryRecordedLines $lines): array
    {
        $names = [];
        $places = [];

        foreach ($lines->added as $line) {
            $label = $line->values['label'] ?? '';
            $name = trim(class_basename($line->class)." {$label}");
            $names[$line->number] = $name;

            if (in_array($line->class, [ListenEventCommand::class, PushRootStatesCommand::class], true)) {
                continue;
            }

            $places[] = $line->cause
                ->map(static fn (int $cause): string => "{$name} < {$names[$cause]}")
                ->getOrElse($name);
        }

        return $places;
    }

    /**
     * How many queries the command sends.
     */
    private function queriesOf(StockBoxCommand $command): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->dispatch($command);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
