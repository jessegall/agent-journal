<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Recordings\ProgramAnnouncer;
use App\Engine\Recordings\RecordedPrograms;
use Carbon\CarbonImmutable;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Events\Dispatcher;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProgramAnnouncer::class)]
final class ProgramAnnouncerTest extends EngineTestCase
{
    public function test_a_worker_is_noted_until_it_ends_and_follows_the_recording_from_its_next_start(): void
    {
        $programs = $this->app->make(RecordedPrograms::class);
        $recording = new Recording('first', CarbonImmutable::now()->addMinutes(5));
        $worker = ['queue:work', 'images', '--tries=1'];

        $before = $this->started($worker);
        $expected = $programs->all();

        $this->assertCount(1, $expected);
        $this->assertSame($expected, $programs->missingIn($recording, $expected));

        $before->dispatch(new CommandFinished($worker[0], self::inputOf($worker), new NullOutput(), 0));

        $this->assertSame([], $programs->all());
        $this->assertSame($expected, $programs->missingIn($recording, $expected));

        $this->started($worker, new Some($recording));

        $this->assertSame([], $programs->missingIn($recording, $expected));
    }

    public function test_a_hook_worker_is_the_same_program_whichever_process_started_it(): void
    {
        $this->started(['journal:handle-hook-events', '--place=1', '--workers=2', '--parent=70']);
        $this->started(['journal:handle-hook-events', '--place=1', '--workers=2', '--parent=71']);
        $this->started(['journal:handle-hook-events', '--place=2', '--workers=2', '--parent=71']);

        $this->assertCount(2, $this->app->make(RecordedPrograms::class)->all());
    }

    public function test_a_program_that_runs_one_piece_of_work_is_not_noted(): void
    {
        $this->started(['queue:work', 'turns', '--once', '--timeout=0']);
        $this->started(['schedule:run']);

        $this->assertSame([], $this->app->make(RecordedPrograms::class)->all());
    }

    /**
     * The events of a program that started the command.
     *
     * @param  list<string>  $command
     * @param  Some<Recording>|None  $recording
     * @return Dispatcher
     */
    private function started(array $command, Some|None $recording = new None()): Dispatcher
    {
        $events = new Dispatcher($this->app);

        $this->app->make(ProgramAnnouncer::class)->announce($events, $recording);

        $events->dispatch(new CommandStarting($command[0], self::inputOf($command), new NullOutput()));

        return $events;
    }

    /**
     * @param  list<string>  $command
     */
    private static function inputOf(array $command): ArgvInput
    {
        return new ArgvInput(['artisan', ...$command]);
    }
}
