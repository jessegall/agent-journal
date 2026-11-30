<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Bus\Contracts\CommandBus;
use App\Models\Runs\ProcessOutput;
use App\Processes\Commands\MoveOutput\MoveOutputCommand;
use App\Processes\Exceptions\MoveRefused;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\ProcessOutputAccess;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A run goes on under a number once: asked again, the move answers the same number; a run admitted to wait in the
 * foreground is refused, one that ended first gets none, and a number is never given twice nor read by another.
 */
#[TestsCommand(MoveOutputCommand::class)]
final class MoveOutputTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_numbered_run_answers_the_same_number_when_the_move_is_asked_again(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $number = ProcessOutput::create($run, 10)->number;

        $this->assertSame($number, $this->app->make(CommandBus::class)->run(new MoveOutputCommand($run->id)));
    }

    public function test_numbers_rise_and_are_never_given_twice(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->actAs('Runner');
        $first = ProcessOutput::create($journal->createProcessRun('Read', 'cat composer.json'), 10)->number;
        $second = ProcessOutput::create($journal->createProcessRun('List', 'ls'), 10)->number;

        $this->assertGreaterThan($first, $second);
    }

    public function test_a_foreground_run_is_refused_and_an_ended_one_gets_no_number(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $bus = $this->app->make(CommandBus::class);

        $this->assertThrows(fn () => $bus->run(new MoveOutputCommand($run->id)), MoveRefused::class);

        $run->markStopped('ended before its wait');

        $this->assertNull($bus->run(new MoveOutputCommand($run->id)));
    }

    public function test_an_unknown_number_and_another_actors_number_are_refused_alike(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->agent('Peer')->actAs('Runner');
        $number = ProcessOutput::create($journal->createProcessRun('Read', 'cat composer.json'), 10)->number;
        $access = $this->app->make(ProcessOutputAccess::class);

        $this->assertSame($number, ProcessOutput::findOfRun($access->runOf($number)->id)?->number);

        $journal->actAs('Peer');

        $this->assertThrows(fn () => $access->runOf($number), OutputNumberUnknown::class);
        $this->assertThrows(fn () => $access->runOf($number + 1000), OutputNumberUnknown::class);
    }
}
